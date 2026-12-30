#!/bin/sh
# wp-login.php asks for the second step, too. On the site in ./site.
set -eu
cd site
address=http://127.0.0.1:8080
wp server --host=127.0.0.1 --port=8080 >/dev/null 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT
for attempt in 1 2 3 4 5 6 7 8 9 10; do
	curl -sf -o /dev/null "$address/" && break
	sleep 1
done
password="$(openssl rand -hex 16)"
id="$(wp user create second_step_person second_step_person@example.com --role=pressylo_reporter --user_pass="$password" --porcelain)"
secret="$(person="$id" wp eval '
	$secret  = \Pressylo\Platform\Auth\TimeBasedCode::create_secret();
	$methods = \Pressylo\Core\Plugin::get_container()->get( \Pressylo\Platform\Auth\TwoFactorMethodRepository::class );
	$type    = \Pressylo\Platform\Auth\TwoFactorMethodType::AuthenticatorApp;
	$methods->begin( (int) getenv( "person" ), $type, $secret );
	$methods->confirm( (int) getenv( "person" ), $type );
	echo $secret;')"

create_code() {
	secret="$secret" later="$1" wp eval 'echo \Pressylo\Platform\Auth\TimeBasedCode::create_code( getenv( "secret" ), intdiv( time(), 30 ) + (int) getenv( "later" ) );'
}

sign_in() {
	curl -s -o page.html -D headers.txt -c cookies.txt -b 'wordpress_test_cookie=WP%20Cookie%20check' \
		--data-urlencode "log=second_step_person" --data-urlencode "pwd=$1" --data-urlencode "redirect_to=$2" --data 'testcookie=1&rememberme=forever' "$address/wp-login.php"
}

sign_in wrong "$address/wp-admin/profile.php"
grep -q login_error page.html
sign_in "$password" "$address/wp-admin/profile.php"
page="$(tr -d '\r' < headers.txt | sed -n 's/^[Ll]ocation: //p')"
case "$page" in *action=pressylo_second_step*) ;; *) echo "Not asked for the code: $page"; exit 1 ;; esac
if grep -q wordpress_logged_in cookies.txt; then echo 'A session began too early.'; exit 1; fi
echo 'OK the right password alone is not enough'

send_code() {
	curl -s -o page.html -b cookies.txt -c cookies.txt "$page"
	nonce="$(sed -n 's/.*name="_wpnonce" value="\([^"]*\)".*/\1/p' page.html)"
	test -n "$nonce"
	curl -s -o page.html -D headers.txt -b cookies.txt -c cookies.txt --data-urlencode "_wpnonce=$nonce" --data "pressylo_method=authenticator_app&pressylo_code=$1" "$page"
}

send_code 000000
grep -q login_error page.html
if grep -q wordpress_logged_in cookies.txt; then echo 'A wrong code was accepted.'; exit 1; fi
send_code "$(create_code 0)"
grep -qi '^location: .*/wp-admin/profile.php' headers.txt
grep -q wordpress_logged_in cookies.txt
test "$(curl -s -o page.html -w '%{http_code}' -b cookies.txt "$address/wp-admin/profile.php")" = 200
echo 'OK the code opens wp-admin'

test "$(curl -s -b cookies.txt "$page" -o /dev/null -w '%{http_code}')" = 302
sign_in "$password" 'https://evil.example/'
page="$(tr -d '\r' < headers.txt | sed -n 's/^[Ll]ocation: //p')"
send_code "$(create_code 1)"
grep -qi '^location: ' headers.txt
if grep -qi '^location: .*evil' headers.txt; then echo 'It leads to a strange website.'; exit 1; fi
echo 'OK it never leads to another website'

curl -s -H 'Content-Type: text/xml' --data "<methodCall><methodName>wp.getProfile</methodName><params><param><value><int>1</int></value></param><param><value><string>second_step_person</string></value></param><param><value><string>$password</string></value></param></params></methodCall>" "$address/xmlrpc.php" | grep -q '<fault>'
echo 'OK XML-RPC does not go around it'
wp user delete "$id" --yes --quiet
test -z "$(wp db query "SELECT id FROM $(wp db prefix)pressylo_two_factor_methods WHERE user_id = $id" --skip-column-names)"
echo 'OK a deleted account leaves no second step'
if [ -s wp-content/debug.log ]; then
	cat wp-content/debug.log
	exit 1
fi
