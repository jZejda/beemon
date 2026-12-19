<?php

declare(strict_types=1);

namespace Deployer;

use Symfony\Component\Console\Input\InputOption;

require 'recipe/laravel.php';

/*
|------------------------------------------------------------------------------
| Beemon — deploy (Deployer 8)
|------------------------------------------------------------------------------
|
| Stejný princip jako u projektu Dalin: kód se nahrává z lokálního gitu
| (`git archive`), assety se sestaví lokálně (na hostingu není Node) a nahrají se
| zvlášť, citlivé soubory (`.env`) žijí v `shared/` na serveru a deploy se jich
| nedotkne.
|
| Použití:
|   dep deploy prod                    nasadí větev main
|   dep deploy prod --tag=v1.0.0       nasadí tag
|   dep deploy prod --branch=feature   nasadí jinou větev
|   dep rollback prod                  vrátí předchozí release
|   dep ssh prod                       shell v current release
|   dep releases prod                  výpis releasů
|   dep config:upload prod             nahraje .deploy/prod/.env (jen když na serveru chybí)
|   dep admin:create prod -o email=jmeno@example.com   založí super admina, vypíše odkaz na nastavení hesla
|
| Struktura na serveru ({{deploy_path}}):
|   releases/   posledních {{keep_releases}} releasů
|   shared/     .env a storage/
|   current ->  releases/N
|
| Document root domény musí v administraci hostingu ukazovat na
| {{deploy_path}}/current/public — viz docs/deployment.md.
|
*/

// -----------------------------------------------------------------------------
// Projekt
// -----------------------------------------------------------------------------

set('application', 'beemon');
set('repository', 'https://github.com/jZejda/beemon.git');
set('keep_releases', 5);
set('branch', 'main');

// Sdílený hosting je pomalý, composer install umí přetáhnout výchozích 300 s.
set('default_timeout', 900);

// -----------------------------------------------------------------------------
// Sdílený hosting (Webglobe)
// -----------------------------------------------------------------------------

// Vše běží pod jedním systémovým uživatelem, setfacl k dispozici není.
set('writable_mode', 'chmod');

// Na hostingu je `php` často starší CLI verze, vynucujeme 8.4.
set('bin/php', 'php8.4');

// Composer CLI běžně naráží na memory_limit sdíleného hostingu.
set('env', ['COMPOSER_MEMORY_LIMIT' => '-1']);

// storage/ (logy, cache, uploady) a .env přežívají releasy.
set('shared_dirs', ['storage']);
set('shared_files', ['.env']);

// -----------------------------------------------------------------------------
// Přenos kódu
// -----------------------------------------------------------------------------
//
// local_archive (výchozí): `git archive` z lokálního repa, upload tar.gz.
//   Server nepotřebuje git ani přístup na GitHub, nasazuje se to, co je v gitu.
// archive: server si udělá bare mirror {{repository}} (repo je veřejné).
//   Přepnutí ad hoc: `dep deploy prod --strategy=archive`

option('strategy', null, InputOption::VALUE_REQUIRED, 'Přenos kódu: local_archive|archive|clone');

set('update_code_strategy', function (): string {
    $strategy = input()->hasOption('strategy') ? input()->getOption('strategy') : null;

    if (empty($strategy)) {
        return 'local_archive';
    }

    if (! in_array($strategy, ['local_archive', 'archive', 'clone'], true)) {
        throw new \InvalidArgumentException(
            "Neznámá hodnota --strategy={$strategy}. Povoleno: local_archive, archive, clone."
        );
    }

    return (string) $strategy;
});

// -----------------------------------------------------------------------------
// Hosty
// -----------------------------------------------------------------------------
//
// TODO: po založení hostingu doplnit server, SSH uživatele, port a cestu
//       (hodnoty "TODO" deploy odmítne, viz deploy:check_host).
//       Document root domény musí ukazovat na {{deploy_path}}/current/public.

host('prod')
    ->setHostname('TODO.webglobe.com')
    ->setRemoteUser('TODO')
    ->setPort(20000)
    ->setDeployPath('/home/html/TODO/jirizejda.cz/_sub/beemon')
    ->setLabels(['stage' => 'prod'])
    ->set('public_url', 'https://beemon.jirizejda.cz');

// -----------------------------------------------------------------------------
// Vite assety: buildí se lokálně, na hostingu není Node
// -----------------------------------------------------------------------------

// Lokální Node bývá pro Vite starý, build proto běží v Sail kontejneru.
// V CI se přepíše proměnnou BEEMON_NPM_BUILD (např. "pnpm build").
set('bin/npm_build', fn () => getenv('BEEMON_NPM_BUILD') ?: './vendor/bin/sail pnpm build');

desc('Sestaví Vite assety lokálně');
task('assets:build', function (): void {
    // Zapomenutý dev server (public/hot) by nasazené stránky poslal na localhost.
    runLocally('rm -f public/hot');
    runLocally('{{bin/npm_build}}', timeout: 900);
})->once();

desc('Nahraje sestavené assety do nové release');
task('assets:upload', function (): void {
    $build = getcwd().'/public/build';

    if (! is_dir($build) || ! is_file($build.'/manifest.json')) {
        throw new \RuntimeException('Chybí public/build/manifest.json, nejdřív musí projít assets:build.');
    }

    upload('public/build/', '{{release_path}}/public/build/');
});

desc('Sestaví a nahraje Vite assety');
task('assets', ['assets:build', 'assets:upload']);

// -----------------------------------------------------------------------------
// Konfigurace (.env)
// -----------------------------------------------------------------------------
//
// Citlivý .env drží lokálně adresář .deploy/<alias>/ (je v .gitignore, repo je
// veřejné, nikdy ho necommitovat). Šablona: .env.production.example.

set('local_config_dir', '.deploy/{{alias}}');

desc('Nahraje .deploy/<alias>/.env do shared/ (existující nepřepisuje)');
task('config:upload', function (): void {
    $local = parse('{{local_config_dir}}').'/.env';
    $remote = parse('{{deploy_path}}/shared/.env');

    if (! file_exists($local)) {
        throw new \RuntimeException("Lokální {$local} neexistuje. Vytvoř ho podle .env.production.example.");
    }

    run('mkdir -p {{deploy_path}}/shared');

    if (test("[ -s {$remote} ]")) {
        warning("{$remote} už na serveru je, přeskakuji. Pro přepsání ho nejdřív smaž.");

        return;
    }

    upload($local, $remote);
    info("Nahráno: {$remote}");
});

desc('Stáhne .env ze serveru do .deploy/<alias>/ (záloha)');
task('config:download', function (): void {
    $dir = parse('{{local_config_dir}}');

    if (! is_dir($dir) && ! mkdir($dir, 0o755, true) && ! is_dir($dir)) {
        throw new \RuntimeException("Nepodařilo se vytvořit {$dir}.");
    }

    $remote = parse('{{deploy_path}}/shared/.env');

    if (! test("[ -f {$remote} ]")) {
        throw new \RuntimeException("Na serveru není {$remote}.");
    }

    download($remote, "{$dir}/.env");
    info("Staženo: {$remote} → {$dir}/.env");
});

// -----------------------------------------------------------------------------
// Kontroly před vydáním release
// -----------------------------------------------------------------------------

desc('Odmítne nasazení na host, který ještě nemá vyplněné TODO hodnoty');
task('deploy:check_host', function (): void {
    $host = currentHost();

    foreach ([$host->getHostname(), $host->getRemoteUser(), $host->getDeployPath()] as $value) {
        if (str_contains((string) $value, 'TODO')) {
            throw new \RuntimeException(
                "Host '{$host->getAlias()}' má v deploy.php nevyplněnou hodnotu TODO ({$value}). Doplň server, uživatele a cestu."
            );
        }
    }
});

desc('Ověří, že deployovaný cíl odpovídá lokálnímu HEAD (assety se staví z pracovní kopie)');
task('deploy:check_local_target', function (): void {
    if (get('update_code_strategy') !== 'local_archive') {
        return;
    }

    // ^{commit}: u anotovaného tagu vrací `git rev-parse` SHA tag objektu, ne commitu.
    $target = escapeshellarg(get('target').'^{commit}');

    if (runLocally('git rev-parse HEAD') !== runLocally("git rev-parse {$target}")) {
        warning(sprintf(
            'Cíl %s se liší od lokálního HEAD, assety se staví z pracovní kopie. Zvaž `git checkout %s`.',
            get('target'),
            get('target'),
        ));
    }

    if (runLocally('git status --porcelain') !== '') {
        warning('Pracovní kopie má necommitnuté změny, do release jde jen to, co je v gitu.');
    }
})->once();

desc('Ověří, že je na serveru připravený .env');
task('deploy:check_shared', function (): void {
    if (! test('[ -s {{deploy_path}}/shared/.env ]')) {
        throw new \RuntimeException(parse(
            "Chybí {{deploy_path}}/shared/.env.\n".
            "Připrav ho lokálně v {{local_config_dir}}/.env (šablona .env.production.example) a nahraj:\n".
            "  dep config:upload {{alias}}\n".
            'Podrobně viz docs/deployment.md.'
        ));
    }
});

before('deploy:release', 'deploy:check_local_target');
after('deploy:setup', 'deploy:check_shared');

// -----------------------------------------------------------------------------
// Artisan kroky navíc
// -----------------------------------------------------------------------------

desc('Vyprázdní cache oprávnění (spatie/laravel-permission)');
task('artisan:permission:cache-reset', artisan('permission:cache-reset', ['skipIfNoEnv']));

desc('Nastaví oprávnění výchozích rolí ve všech včelařstvích podle kódu');
task('artisan:beemon:sync-roles', artisan('beemon:sync-roles', ['showOutput']));

// -----------------------------------------------------------------------------
// Hlavní deploy
// -----------------------------------------------------------------------------
//
// Oproti recipe/laravel.php: bez artisan:reload (na sdíleném hostingu neběží
// perzistentní workeři; e-maily se posílají synchronně) a navíc s uploadem
// assetů a synchronizací rolí po migracích (nové moduly přidávají oprávnění).

desc('Nasadí projekt');
task('deploy', [
    'deploy:prepare',
    'deploy:vendors',
    'assets:upload',
    'artisan:storage:link',
    'artisan:optimize',
    'artisan:migrate',
    'artisan:beemon:sync-roles',
    'artisan:permission:cache-reset',
    'deploy:publish',
]);

// Assety se sestaví jednou, ještě než se sáhne na server.
before('deploy', 'assets:build');

// Zdaleka první: host s hodnotami TODO se nesmí ani začít sestavovat.
before('deploy', 'deploy:check_host');

// Když deploy spadne, uvolni zámek, jinak další pokus skončí na "deploy locked".
after('deploy:failed', 'deploy:unlock');

// -----------------------------------------------------------------------------
// Ruční tasky (nejsou součástí deploye)
// -----------------------------------------------------------------------------

desc('Založí super admina a vypíše odkaz pro nastavení hesla: dep admin:create prod -o email=jmeno@example.com');
task('admin:create', function (): void {
    $email = get('email');

    if (empty($email) || ! is_string($email)) {
        throw new \RuntimeException('Zadej e-mail: dep admin:create prod -o email=jmeno@example.com');
    }

    cd('{{current_path}}');
    writeln(run('{{bin/php}} artisan beemon:create-admin '.escapeshellarg($email).' --no-interaction'));
})->verbose();

desc('Vypíše verzi nasazené aplikace');
task('app:version', function (): void {
    cd('{{current_path}}');
    writeln('REVISION: '.run('cat REVISION'));
    writeln(run('{{bin/php}} artisan --version'));
})->verbose();
