<?php
/**
 * General Configuration
 *
 * All of your system's general configuration settings go in here. You can see a
 * list of the available settings in vendor/craftcms/cms/src/config/GeneralConfig.php.
 *
 * @see \craft\config\GeneralConfig
 * @link https://craftcms.com/docs/5.x/reference/config/general.html
 */

use craft\config\GeneralConfig;
use craft\helpers\App;

return GeneralConfig::create()
    // Set the default week start day for date pickers (0 = Sunday, 1 = Monday, etc.)
    ->defaultWeekStartDay(1)
    // Prevent generated URLs from including "index.php"
    ->omitScriptNameInUrls()
    // Preload Single entries as Twig variables
    ->preloadSingles()
    // Prevent user enumeration attacks
    ->preventUserEnumeration()
    // don't announce the cms in every response's headers
    ->sendPoweredByHeader(false)
    // servers run queued jobs (like form emails) from cron every minute; craft's own runner only starts on full page loads
    ->runQueueAutomatically(App::env('CRAFT_ENVIRONMENT') === 'dev')
    // Set the @webroot alias so the clear-caches command knows where to find CP resources
    ->aliases([
        '@webroot' => dirname(__DIR__) . '/web',
    ])
    // local docker only: the php image ships the mariadb client, which verifies tls by default and so rejects mysql 8's
    // self-signed certificate; both commands are craft's defaults with --skip-ssl added. servers use the mysql client, so
    // they keep craft's own commands (null)
    ->backupCommand(App::env('CRAFT_ENVIRONMENT') === 'dev'
        ? 'mysqldump --skip-ssl --add-drop-table --comments --create-options --dump-date ' .
          '--no-autocommit --routines --set-charset --triggers --no-tablespaces --single-transaction ' .
          '--host={server} --port={port} --user={user} --password={password} {database} > {file}'
        : null
    )
    ->restoreCommand(App::env('CRAFT_ENVIRONMENT') === 'dev'
        ? 'mysql --skip-ssl --host={server} --port={port} --user={user} --password={password} {database} < {file}'
        : null
    )
;
