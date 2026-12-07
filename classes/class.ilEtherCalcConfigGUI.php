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

/**
 * @ilCtrl_IsCalledBy ilEtherCalcConfigGUI: ilObjComponentSettingsGUI
 */
class ilEtherCalcConfigGUI extends ilPluginConfigGUI
{
    protected ilGlobalTemplateInterface $tpl;

    protected ilLanguage $lng;

    protected ilCtrlInterface $ctrl;

    protected \ILIAS\UI\Factory $ui_factory;

    protected \ILIAS\UI\Renderer $ui_renderer;

    public function __construct()
    {
        global $DIC;

        $this->lng = $DIC->language();
        $this->tpl = $DIC->ui()->mainTemplate();
        $this->ctrl = $DIC->ctrl();
        $this->ui_factory = $DIC->ui()->factory();
        $this->ui_renderer = $DIC->ui()->renderer();
    }

    protected function saveConfigurationForm(): void
    {
        global $DIC;
        $form = $this->buildConfigurationForm()->withRequest($DIC->http()->request());
        $data = $form->getData();
        if (is_array($data)) {
            try {
                $settings = $data['settings'];
                ilEtherCalcConfig::getInstance()->setUrl((string) $settings['url']);
                ilEtherCalcConfig::getInstance()->setFullScreen((int) $settings['fullscreen']);
                ilEtherCalcConfig::getInstance()->save();
                $this->ctrl->redirect($this, 'configure');
            } catch (ilException) {
                $this->tpl->setOnScreenMessage('failure', $this->lng->txt('form_input_not_valid'));
            }
        }

        $this->tpl->setContent($this->ui_renderer->render($form));
    }

    protected function buildConfigurationForm(): \ILIAS\UI\Component\Input\Container\Form\Form
    {
        $plugin = $this->getPluginObject();
        $config = ilEtherCalcConfig::getInstance();
        $field = $this->ui_factory->input()->field();
        $section = $field->section(
            [
                'url' => $field->text($plugin->txt('xetc_url'), $plugin->txt('xetc_url_info'))
                    ->withValue($config->getUrl()),
                'fullscreen' => $field->checkbox($plugin->txt('xetc_fullscreen'), $plugin->txt('xetc_fullscreen_info'))
                    ->withValue((bool) $config->getFullScreen()),
            ],
            $this->lng->txt('settings')
        );

        return $this->ui_factory->input()->container()->form()->standard(
            $this->ctrl->getFormAction($this, 'saveConfigurationForm'),
            ['settings' => $section]
        );
    }

    protected function showConfigurationForm(): void
    {
        $this->tpl->setContent($this->ui_renderer->render($this->buildConfigurationForm()));
    }

    public function performCommand(string $cmd): void
    {
        switch ($cmd) {
            case 'saveConfigurationForm':
                $this->saveConfigurationForm();
                break;

            case 'showConfigurationForm':
            default:
                $this->showConfigurationForm();
                break;
        }
    }
}
