"""Vérifications métier sur une base temporaire : python tests/integration.py."""

import html
from contextlib import closing
import http.cookiejar
import os
from pathlib import Path
import re
import shutil
import socket
import sqlite3
import subprocess
import tempfile
import time
import urllib.error
import urllib.parse
import urllib.request


ROOT = Path(__file__).resolve().parents[1]
CHECKS = 0


def check(condition, message):
    global CHECKS
    if not condition:
        raise AssertionError(message)
    CHECKS += 1


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


class Browser:
    def __init__(self, base):
        self.base = base
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(self.jar), NoRedirect()
        )

    def request(self, path, data=None):
        payload = urllib.parse.urlencode(data).encode() if data is not None else None
        request = urllib.request.Request(self.base + path, data=payload)
        try:
            response = self.opener.open(request, timeout=10)
        except urllib.error.HTTPError as error:
            response = error
        with response:
            body = response.read().decode('utf-8')
            check(not re.search(r'(?:Fatal error|Warning|Parse error|Deprecated):', body), path + ': PHP')
            return response.status, response.headers.get('Location', ''), body

    def csrf(self, path):
        status, _, body = self.request(path)
        check(status == 200, path + ': formulaire accessible')
        match = re.search(r'name="csrf_token"\s+value="([^"]+)"', body)
        check(match is not None, path + ': jeton présent')
        return html.unescape(match.group(1))

    def post(self, path, form_path, **fields):
        fields['csrf_token'] = self.csrf(form_path)
        return self.request(path, fields)

    def login(self, email, password='Test1234'):
        return self.post('/connexion', '/connexion', email=email, password=password)


def run_scenarios(base, db):
    visitor, client, other, manager, courier, admin = [Browser(base) for _ in range(6)]
    for path in ['/', '/connexion', '/inscription', '/assets/css/app.css']:
        check(visitor.request(path)[0] == 200, path)
    for code in [403, 404, 500]:
        check(visitor.request('/erreurs/' + str(code))[0] == code, 'Erreur HTTP ' + str(code))
    check(visitor.request('/introuvable')[0] == 404, 'URL inconnue')
    for path in ['/client', '/gestion', '/livreur/missions', '/admin/personnel']:
        check(visitor.request(path)[0] in [302, 303, 403], 'Accès anonyme refusé ' + path)
    check(visitor.request('/connexion', {'email': 'client@test.mg', 'password': 'Test1234'})[0] == 403, 'CSRF connexion')

    fields = dict(name='Client Intégration', email='integration@example.test', phone='0340000000',
                  password='Test1234', password_confirmation='Test1234')
    check(client.post('/inscription', '/inscription', **fields)[1] == '/connexion?inscription=succes', 'Inscription')
    check(other.post('/inscription', '/inscription', **fields)[1].endswith('erreur=email_existe'), 'E-mail unique')
    check(client.login(fields['email'])[1] == '/client', 'Connexion client')
    check(other.login('client2@test.mg')[1] == '/client', 'Autre client')
    check(manager.login('gestionnaire@test.mg')[1] == '/gestion', 'Connexion gestionnaire')
    check(courier.login('livreur@test.mg')[1] == '/livreur/missions', 'Connexion livreur')
    check(admin.login('admin@test.mg')[1] == '/gestion', 'Connexion administrateur')
    check('Client Intégration' in client.request('/client')[2], 'Nom du client connecté')
    check(client.request('/gestion')[0] in [302, 303, 403], 'Client interdit en gestion')
    check(manager.request('/admin/personnel')[0] in [302, 303, 403], 'Administration réservée')

    check(client.post('/client/profil/modifier', '/client/profil/modifier', name='Client Modifié',
                      email=fields['email'], phone='0341111111')[1].endswith('profil=succes'), 'Modification profil')
    check('Client Modifié' in client.request('/client/profil')[2], 'Profil enregistré')
    check(client.post('/client/mot-de-passe', '/client/mot-de-passe', current_password='faux',
                      new_password='Nouveau1234', password_confirmation='Nouveau1234')[1].endswith('erreur=motdepasse'), 'Ancien mot de passe vérifié')
    check(client.post('/client/mot-de-passe', '/client/mot-de-passe', current_password='Test1234',
                      new_password='Nouveau1234', password_confirmation='Nouveau1234')[1].endswith('motdepasse=succes'), 'Mot de passe modifié')

    def create(label):
        result = client.post('/client/livraisons/nouvelle', '/client/livraisons/nouvelle',
                             pickup_address='Collecte intégration', destination_address='Destination intégration',
                             recipient_name=label, recipient_phone='0340000000', package_description='Colis test', weight='1.5')
        check(result[1] == '/client/livraisons?succes=creee', 'Création demande ' + label)
        return db.execute('SELECT id FROM demandes_livraison WHERE nom_destinataire=?', (label,)).fetchone()[0]

    delivered, failed, refused, cancelled = [create(label) for label in ['Livraison test', 'Échec test', 'Refus test', 'Annulation test']]
    check(other.request('/client/livraisons/' + str(delivered))[0] == 404, 'Autre client ne lit pas la demande')
    check(other.post('/client/livraisons/' + str(delivered) + '/annuler', '/client')[0] == 404, 'Autre client ne peut pas annuler')
    check(client.post('/client/livraisons/' + str(cancelled) + '/annuler', '/client/livraisons/' + str(cancelled))[1].endswith('annulation=succes'), 'Annulation en attente')

    for ident in [delivered, failed]:
        path = '/gestion/demandes/' + str(ident)
        check(manager.post(path + '/accepter', path)[1].endswith('succes=etat'), 'Acceptation')
        check(manager.post(path + '/refuser', path)[1].endswith('erreur=etat'), 'Refus après acceptation interdit')
        check(manager.post(path + '/affecter', path + '/affecter', courier_id='1')[1].endswith('erreur=affectation'), 'Compte client non affectable')
        check(manager.post(path + '/affecter', path + '/affecter', courier_id='3')[1].endswith('succes=etat'), 'Affectation')
        check(manager.post(path + '/affecter', '/gestion', courier_id='3')[1].endswith('erreur=affectation'), 'Double affectation interdite')
        for state in ['RECUPEREE', 'EN_TRANSIT']:
            mission = '/livreur/missions/' + str(ident) + '/maj'
            check(courier.post(mission, mission, status='LIVREE')[1].endswith('erreur=validation'), 'Étape ou preuve manquante refusée')
            check(courier.post(mission, mission, status=state, note='Suivi test')[1].endswith('succes=etat'), 'Progression ' + state)

    path = '/gestion/demandes/' + str(refused)
    check(manager.post(path + '/refuser', path)[1].endswith('succes=etat'), 'Refus en attente')
    check(manager.post(path + '/affecter', '/gestion', courier_id='3')[1].endswith('erreur=affectation'), 'Demande refusée non affectable')
    check(courier.request('/livreur/missions/' + str(refused))[0] == 404, 'Mission non affectée inaccessible')
    check(courier.post('/livreur/missions/' + str(refused) + '/maj', '/livreur/missions', status='RECUPEREE')[0] == 404, 'Mission non affectée non modifiable')

    path = '/livreur/missions/' + str(delivered) + '/maj'
    check(courier.post(path, path, status='LIVREE', received_by_name='Alice', delivered_at='2026-99-99T12:00')[1].endswith('erreur=validation'), 'Date invalide refusée')
    check(courier.post(path, path, status='LIVREE', received_by_name='Alice', delivered_at='2026-12-07T12:00')[1].endswith('succes=etat'), 'Livraison confirmée')
    path = '/livreur/missions/' + str(failed) + '/maj'
    check(courier.post(path, path, status='ECHEC')[1].endswith('erreur=validation'), 'Motif obligatoire')
    check(courier.post(path, path, status='ECHEC', failure_reason='Destinataire absent')[1].endswith('succes=etat'), 'Échec enregistré')
    expected = ['EN_ATTENTE', 'ACCEPTEE', 'AFFECTEE', 'RECUPEREE', 'EN_TRANSIT', 'LIVREE']
    events = [r[0] for r in db.execute('SELECT nouvel_etat FROM historique_etats_livraison WHERE id_demande_livraison=? ORDER BY id', (delivered,))]
    check(events == expected, 'Historique complet')
    check('Alice' in client.request('/client/livraisons/' + str(delivered))[2], 'Preuve consultable par client')
    check('Destinataire absent' in manager.request('/gestion/demandes/' + str(failed))[2], 'Motif consultable par gestionnaire')
    check(courier.request('/livreur/missions/' + str(delivered) + '/maj')[0] == 303, 'Mission terminée non modifiable')

    for path in ['/gestion', '/gestion/demandes', '/gestion/demandes/en-attente', '/gestion/livraisons',
                 '/gestion/livraisons/historique', '/gestion/livreurs', '/admin/personnel']:
        browser = admin if path.startswith('/admin') else manager
        check(browser.request(path)[0] == 200, 'Page gestion ' + path)
    for path in ['/livreur', '/livreur/tableau-de-bord', '/livreur/missions', '/livreur/missions/historique']:
        check(courier.request(path)[0] == 200, 'Page livreur ' + path)
    check('Aucune livraison' in manager.request('/gestion/demandes?q=introuvable')[2], 'Recherche vide')
    check('Aucune livraison' in courier.request('/livreur/missions/historique?statut=EN_TRANSIT')[2], 'Historique ne contient pas de mission en cours')
    check('&lt;script&gt;' in manager.request('/gestion/demandes?q=%3Cscript%3E')[2], 'Recherche échappée')
    check(manager.request('/gestion/demandes?page%5B%5D=x')[0] == 200, 'Pagination mal formée')

    # Vérifier que création et historique sont annulés ensemble en cas de panne.
    before = db.execute('SELECT COUNT(*) FROM demandes_livraison').fetchone()[0]
    db.execute("CREATE TRIGGER test_failure BEFORE INSERT ON historique_etats_livraison BEGIN SELECT RAISE(ABORT, 'test'); END")
    db.commit()
    result = client.post('/client/livraisons/nouvelle', '/client/livraisons/nouvelle', pickup_address='A',
                         destination_address='B', recipient_name='Rollback', recipient_phone='0340000000', package_description='Test')
    check(result[1].endswith('erreur=serveur'), 'Erreur historique remontée')
    check(db.execute('SELECT COUNT(*) FROM demandes_livraison').fetchone()[0] == before, 'Création atomique')
    db.execute('DROP TRIGGER test_failure')
    db.commit()

    check(admin.post('/admin/personnel', '/admin/personnel', name='Nouveau Livreur', email='personnel@example.test',
                     phone='0340000000', role='LIVREUR', password='Test1234')[1].endswith('succes=creation'), 'Création personnel')
    staff_id = db.execute("SELECT id FROM utilisateurs WHERE courriel='personnel@example.test'").fetchone()[0]
    staff = Browser(base)
    check(staff.login('personnel@example.test')[1] == '/livreur/missions', 'Connexion personnel créé')
    check(staff.request('/livreur/missions/' + str(delivered))[0] == 404, 'Autre livreur ne lit pas la mission')
    check(staff.request('/livreur/missions/' + str(delivered) + '/maj')[0] == 404, 'Autre livreur ne lit pas le formulaire')
    check(staff.post('/livreur/missions/' + str(failed) + '/maj', '/livreur/missions', status='RECUPEREE')[0] == 404, 'Autre livreur ne modifie pas la mission')
    check('Aucune livraison' in staff.request('/livreur/missions')[2], 'Livreur sans affectation : liste vide')
    check(manager.post('/gestion/livreurs/3/etat', '/gestion/livreurs', est_actif='0')[1].endswith('erreur=etat'), 'Livreur en mission non désactivable')
    check(manager.post('/gestion/livreurs/' + str(staff_id) + '/etat', '/gestion/livreurs', est_actif='0')[1].endswith('succes=etat'), 'Désactivation livreur')
    check(staff.request('/livreur/missions')[0] in [302, 303, 403], 'Session désactivée bloquée')
    check(staff.login('personnel@example.test')[1].endswith('erreur=identifiants'), 'Compte inactif non connecté')
    check(manager.post('/gestion/livreurs/' + str(staff_id) + '/etat', '/gestion/livreurs', est_actif='1')[1].endswith('succes=etat'), 'Réactivation livreur')
    check(manager.post('/gestion/livreurs/1/etat', '/gestion/livreurs', est_actif='0')[1].endswith('erreur=etat'), 'Compte client protégé')

    # Plus d'une page de demandes pour contrôler compteurs et navigation.
    client_id = db.execute('SELECT id FROM utilisateurs WHERE courriel=?', (fields['email'],)).fetchone()[0]
    for index in range(12):
        db.execute(
            "INSERT INTO demandes_livraison (code_suivi, id_client, adresse_collecte, adresse_destination, nom_destinataire, telephone_destinataire, description_colis, etat) VALUES (?, ?, 'A', 'B', 'Pagination', '0340000000', 'Test', 'EN_ATTENTE')",
            ('PAG-' + str(index), client_id)
        )
    db.commit()
    page = manager.request('/gestion/demandes?page=2')[2]
    check('Page 2' in page, 'Deuxième page gestionnaire')
    check('PAG-11' not in page.split('</main>')[0], 'Pas de doublon entre pages')
    page = client.request('/client/livraisons?page=2')[2]
    check('Page 2' in page, 'Deuxième page client')
    check(client.request('/client?page%5B%5D=x')[0] == 200, 'Paramètre page invalide client')
    page = manager.request('/gestion?statut=LIVREE')[2]
    global_pending = db.execute("SELECT COUNT(*) FROM demandes_livraison WHERE etat='EN_ATTENTE'").fetchone()[0]
    numbers = [int(n) for n in re.findall(r'<strong>\s*(\d+)\s*</strong>', page)]
    check(numbers[0] == global_pending, 'Compteur global indépendant du filtre')

    for browser, home in [(client, '/client'), (manager, '/gestion'), (courier, '/livreur/missions'), (admin, '/admin/personnel')]:
        check(browser.post('/deconnexion', home)[1] == '/connexion?deconnexion=succes', 'Déconnexion')
        check(browser.request(home)[0] in [302, 303, 403], 'Session fermée')


def main():
    php = shutil.which('php')
    if not php:
        raise RuntimeError('PHP doit être disponible dans PATH.')
    for file in list((ROOT / 'app').rglob('*.php')) + list((ROOT / 'scripts').glob('*.php')):
        result = subprocess.run([php, '-l', str(file)], capture_output=True, text=True)
        check(result.returncode == 0, result.stdout + result.stderr)
    with tempfile.TemporaryDirectory(prefix='livraison-tests-') as directory:
        directory = Path(directory).resolve()
        check(directory.parent == Path(tempfile.gettempdir()).resolve(), 'Répertoire temporaire isolé')
        env = dict(os.environ, LIVRAISON_DB_PATH=str(directory / 'app.sqlite'), APP_ENV='test')
        subprocess.run([php, 'scripts/init-db.php', '--demo'], cwd=ROOT, env=env, check=True, capture_output=True)
        subprocess.run([php, 'scripts/init-db.php', '--demo'], cwd=ROOT, env=env, check=True, capture_output=True)
        with socket.socket() as sock:
            sock.bind(('127.0.0.1', 0))
            port = sock.getsockname()[1]
        with (directory / 'server.log').open('w+', encoding='utf-8') as log:
            server = subprocess.Popen([php, '-S', '127.0.0.1:' + str(port), '-t', str(ROOT / 'public')],
                                      cwd=ROOT, env=env, stdout=log, stderr=log)
            try:
                base = 'http://127.0.0.1:' + str(port)
                for attempt in range(50):
                    try:
                        urllib.request.urlopen(base, timeout=1).close()
                        break
                    except (OSError, urllib.error.URLError):
                        time.sleep(0.1)
                else:
                    raise RuntimeError('Le serveur PHP ne démarre pas.')
                with closing(sqlite3.connect(env['LIVRAISON_DB_PATH'])) as db:
                    run_scenarios(base, db)
            except Exception:
                log.flush()
                log.seek(0)
                print(log.read()[-4000:])
                raise
            finally:
                server.terminate()
                server.wait(timeout=10)
    print(str(CHECKS) + ' vérifications réussies sur une base temporaire.')


if __name__ == '__main__':
    main()
