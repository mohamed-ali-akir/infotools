#!/usr/bin/env bash
# Crée un contrôleur de domaine Active Directory de TEST (Samba) sur une machine Debian/Ubuntu
# jetable, avec les groupes et comptes utilisés par tests/Feature/LdapIntegrationTest.php.
# À lancer en root. NE PAS utiliser sur un serveur de production.
set -euo pipefail

# Mots de passe : lus dans l'environnement s'ils sont fournis (SAMBA_ADMIN_PASS, SAMBA_ALICE_PASS...),
# sinon tirés au hasard à chaque installation. Aucun mot de passe n'est écrit dans le dépôt.
# Le préfixe « Aa1# » garantit la complexité exigée par l'AD (majuscule, minuscule, chiffre, symbole).
random_pass() { echo "Aa1#$(head -c 8 /dev/urandom | od -An -tx1 | tr -d ' \n')"; }
ADMIN_PASS="${SAMBA_ADMIN_PASS:-$(random_pass)}"
ALICE_PASS="${SAMBA_ALICE_PASS:-$(random_pass)}"
CLAIRE_PASS="${SAMBA_CLAIRE_PASS:-$(random_pass)}"
DEV_PASS="${SAMBA_DEV_PASS:-$(random_pass)}"
BRUNO_PASS="${SAMBA_BRUNO_PASS:-$(random_pass)}"

apt-get update
apt-get install -y samba samba-ad-dc winbind ldap-utils
systemctl disable --now smbd nmbd winbind 2>/dev/null || true
rm -f /etc/samba/smb.conf

samba-tool domain provision --realm=CORP.LOCAL --domain=CORP --server-role=dc \
    --dns-backend=SAMBA_INTERNAL --adminpass="$ADMIN_PASS" --use-rfc2307
samba -D && sleep 5

samba-tool group add Commerciaux
samba-tool group add Responsables
samba-tool group add Developpeurs
samba-tool user create alice.martin "$ALICE_PASS" --given-name=Alice --surname=Martin --mail-address=alice.martin@corp.local
samba-tool user create claire.leroy "$CLAIRE_PASS" --given-name=Claire --surname=Leroy --mail-address=claire.leroy@corp.local
samba-tool user create dev.durand "$DEV_PASS" --given-name=Dev --surname=Durand
samba-tool group addmembers Commerciaux alice.martin
samba-tool group addmembers Responsables claire.leroy
samba-tool group addmembers Developpeurs dev.durand
# groupe imbriqué : « Equipe Lyon » est membre de « Commerciaux »
samba-tool group add "Equipe Lyon"
samba-tool user create bruno.petit "$BRUNO_PASS" --given-name=Bruno --surname=Petit
samba-tool group addmembers "Equipe Lyon" bruno.petit
samba-tool group addmembers Commerciaux "Equipe Lyon"

# Le certificat du DC est émis pour <nom-machine>.corp.local par l'autorité ci-dessous
HOSTS_LINE="127.0.0.1 $(hostname).corp.local"
grep -qxF "$HOSTS_LINE" /etc/hosts || echo "$HOSTS_LINE" >> /etc/hosts
echo "Mot de passe administrateur du domaine : $ADMIN_PASS"
echo "Autorité de certification : /var/lib/samba/private/tls/ca.pem"
echo "Test : LDAP_TEST_HOST=ldaps://$(hostname).corp.local:636 LDAP_TEST_BASE_DN='DC=corp,DC=local' LDAP_TEST_DOMAIN=corp.local \\"
echo "       LDAP_TEST_CA_CERT=/var/lib/samba/private/tls/ca.pem LDAP_TEST_COMMERCIAL='alice.martin:$ALICE_PASS' \\"
echo "       LDAP_TEST_MANAGER='claire.leroy:$CLAIRE_PASS' LDAP_TEST_OTHER='dev.durand:$DEV_PASS' \\"
echo "       LDAP_TEST_NESTED='bruno.petit:$BRUNO_PASS' \\"
echo "       php artisan test --filter=LdapIntegrationTest"
