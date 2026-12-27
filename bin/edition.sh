# Sourced by the scripts beside it: which of the two shops they work on. "pl" is Kartony Wiśnik, "en" is Cherrybarrow Boxes.
EDITION="${1:-pl}"
case "$EDITION" in
  pl) export COMPOSE_PROJECT_NAME=kartony-wisnik SHOP_PORT=8880 MAIL_PORT=8881 ;;
  en) export COMPOSE_PROJECT_NAME=cherrybarrow-boxes SHOP_PORT=8890 MAIL_PORT=8891 ;;
  *) echo "There is no shop \"$EDITION\", take pl or en" >&2; exit 1 ;;
esac
readonly EDITION

in_shop() {
  docker compose exec -T -u www-data shop "$@"
}
