<?php

declare(strict_types=1);

namespace Falkensund\FsDemo\Seed;

use TYPO3\CMS\Core\Schema\TcaSchemaFactory;

/**
 * Backend roles and customers. Permissions are derived from the TCA, so a new field with "exclude" is not forgotten.
 */
final readonly class AccountSeeder
{
    private const CONTENT_TABLES = ['pages', 'tt_content', 'sys_file_reference', 'sys_file_metadata', 'tx_fssitepackage_card', 'tx_fssitepackage_faq', 'tx_fssitepackage_figure', 'tx_fssitepackage_milestone', 'tx_fssitepackage_slice', 'tx_fssitepackage_step'];
    private const RECORD_TABLES = ['tx_fssitepackage_person', 'tx_fssitepackage_location', 'tx_fssitepackage_opening_hour', 'tx_fssitepackage_opening_exception', 'tx_fsevents_event'];
    private const OUTAGE_TABLES = ['tx_fsservice_outage', 'tx_fsservice_outage_update'];
    /** An editor must not change these, although they are exclude fields of tables they work with. */
    private const RESERVED_FIELDS = ['pages:is_siteroot', 'pages:TSconfig', 'pages:tsconfig_includes', 'pages:php_tree_stop', 'pages:module', 'pages:extendToSubpages', 'pages:fe_group', 'pages:backend_layout', 'pages:backend_layout_next_level', 'tt_content:fe_group', 'tt_content:sectionIndex'];

    public function __construct(
        private RecordWriter $writer,
        private TcaSchemaFactory $schemaFactory,
        private Fixtures $fixtures,
    ) {}

    public function seed(): void
    {
        $this->create('sys_filemounts', 1, ['title' => 'Stadtwerke', 'identifier' => '1:/stadtwerke/']);
        $this->create('sys_filemounts', 2, ['title' => 'Bäder', 'identifier' => '1:/baeder/']);

        $editor = [
            'tables_select' => implode(',', [...self::CONTENT_TABLES, ...self::RECORD_TABLES, 'sys_file', 'sys_category']),
            'tables_modify' => implode(',', [...self::CONTENT_TABLES, ...self::RECORD_TABLES]),
            'non_exclude_fields' => implode(',', $this->excludeFields([...self::CONTENT_TABLES, ...self::RECORD_TABLES])),
            'explicit_allowdeny' => implode(',', $this->contentTypes(['html', 'fsservice_portal', 'felogin_login'])),
            'pagetypes_select' => '1,3,4,254,1766391001,1766391002',
            'groupMods' => 'web_layout,records,media_management,workspaces_publish,dashboard,user_setup',
            'file_permissions' => 'readFolder,writeFolder,addFolder,renameFolder,readFile,writeFile,addFile,renameFile,replaceFile,moveFile,copyFile,deleteFile',
            'custom_options' => '',
        ];
        $this->create('be_groups', 1, [...$editor, 'title' => 'Redaktion Stadtwerke', 'db_mountpoints' => '1', 'file_mountpoints' => '1', 'allowed_languages' => '0,1,2', 'workspace_perms' => 0, 'description' => 'Arbeitet nur im Arbeitsbereich, veröffentlicht nicht.']);
        // Registrations are personal data: only the people who run the courses may see them.
        $this->create('be_groups', 2, [...$editor, 'tables_select' => $editor['tables_select'] . ',tx_fsevents_registration', 'groupMods' => $editor['groupMods'] . ',fs_events_registrations', 'title' => 'Redaktion Bäder', 'db_mountpoints' => '500', 'file_mountpoints' => '2', 'allowed_languages' => '0,1', 'workspace_perms' => 1, 'description' => 'Nur Bäder, veröffentlicht direkt.']);
        $this->create('be_groups', 3, [
            'title' => 'Störungsdienst',
            'tables_select' => implode(',', self::OUTAGE_TABLES),
            'tables_modify' => implode(',', self::OUTAGE_TABLES),
            'non_exclude_fields' => implode(',', $this->excludeFields(self::OUTAGE_TABLES)),
            'groupMods' => 'fs_service_outages,dashboard,user_setup',
            'availableWidgets' => 'fsOutages',
            'TSconfig' => 'options.dashboard.dashboardPresetsForNewUsers = fsOutages',
            'db_mountpoints' => '202',
            'allowed_languages' => '0,1,2',
            'workspace_perms' => 1,
        ]);
        // Restrict translators, not editors of the original: the core copies "l10n_mode=exclude" fields of an original into
        // its translations with the permissions of the editor, a missing language ends in an error on every save.
        $this->create('be_groups', 5, [...$editor, 'title' => 'Übersetzung Stadtwerke', 'db_mountpoints' => '1', 'file_mountpoints' => '1', 'allowed_languages' => '1,2', 'workspace_perms' => 0, 'description' => 'Ändert nur Englisch und Leichte Sprache, nur im Arbeitsbereich.']);
        $this->create('be_groups', 4, ['title' => 'Chefredaktion', 'subgroup' => '1,2', 'tables_select' => 'sys_redirect', 'tables_modify' => 'sys_redirect,sys_category', 'non_exclude_fields' => implode(',', $this->excludeFields(['sys_category'])), 'groupMods' => 'redirects,linkvalidator_checklinks', 'db_mountpoints' => '1,500', 'allowed_languages' => '0,1,2', 'workspace_perms' => 1]);

        $accounts = $this->fixtures->load('accounts.yaml');
        foreach ($accounts['backend'] as $uid => $account) {
            $this->create('be_users', (int)$uid, [
                'username' => $account['username'],
                'password' => $this->fixtures->secret('FS_DEMO_PASSWORD'),
                'realName' => $account['name'],
                'email' => $account['username'] . '@falkensund.example',
                'admin' => $account['admin'] ?? 0,
                'usergroup' => $account['groups'] ?? '',
                'options' => 3,
                'lang' => 'de',
                'disable' => 0,
            ]);
        }

        $this->create('sys_workspace', 1, ['title' => 'Redaktion', 'description' => 'Vier-Augen-Prinzip für die Stadtwerke', 'color' => 'teal', 'adminusers' => 'be_users_11', 'members' => 'be_groups_1,be_groups_5', 'db_mountpoints' => '1', 'publish_access' => 1, 'previewlink_lifetime' => 48]);

        $this->create('fe_groups', 1, ['title' => 'Kundschaft'], 204);
        foreach ($accounts['frontend'] as $uid => $account) {
            $this->create('fe_users', (int)$uid, [
                'username' => $account['username'],
                'password' => $this->fixtures->secret('FS_DEMO_PASSWORD'),
                'name' => $account['name'],
                'email' => $account['username'],
                'usergroup' => '1',
                'endtime' => $account['endtime'] ?? '',
            ], 204);
        }
    }

    /**
     * @param array<string, int|string> $fields
     */
    private function create(string $table, int $uid, array $fields, int $pid = 0): void
    {
        $this->writer->create($table, $fields, $pid, 'stadtwerke', $uid);
    }

    /**
     * @param list<string> $tables
     * @return list<string>
     */
    private function excludeFields(array $tables): array
    {
        $fields = [];
        foreach ($tables as $table) {
            foreach ($this->schemaFactory->get($table)->getFields() as $field) {
                $name = $table . ':' . $field->getName();
                if ($field->supportsAccessControl() && !in_array($name, self::RESERVED_FIELDS, true)) {
                    $fields[] = $name;
                }
            }
        }
        return $fields;
    }

    /**
     * @param list<string> $denied
     * @return list<string>
     */
    private function contentTypes(array $denied): array
    {
        $types = array_diff(array_map(strval(...), array_keys(iterator_to_array($this->schemaFactory->get('tt_content')->getSubSchemata()))), $denied);
        return array_values(array_map(static fn(string $type): string => 'tt_content:CType:' . $type, $types));
    }
}
