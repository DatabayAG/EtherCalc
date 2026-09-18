<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

declare(strict_types=1);

class ilEtherCalcPlugin extends ilRepositoryObjectPlugin
{
    /** @var string */
    public const ID = "xetc";

    /** @var string */
    public const CTYPE = 'Services';

    /** @var string */
    public const CNAME = 'Repository';

    /** @var string */
    public const SLOT_ID = 'robj';

    /** @var string */
    public const PNAME = 'EtherCalc';

    public function getPluginName(): string
    {
        return self::PNAME;
    }

    protected function uninstallCustom(): void
    {
        global $DIC;
        $db = $DIC->database();
        if ($db->tableExists('rep_robj_xetc_data')) {
            $db->dropTable('rep_robj_xetc_data');
        }
        (new ilSetting('ilethercalcplugin'))->deleteAll();
    }

    public function getAssetURL(string $relative_path, bool $versioned = true): string
    {
        $version_suffix = $versioned ? '?version=' . str_replace('.', '-', $this->getVersion()) : '';

        return $this->getRelativeDirectory() . '/templates/' . ltrim($relative_path, '/') . $version_suffix;
    }

    public static function _getIcon(string $a_type): string
    {
        return parent::_getIcon($a_type);
    }
}
