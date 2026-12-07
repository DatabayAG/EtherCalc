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
 * @ilCtrl_isCalledBy ilObjEtherCalcGUI: ilRepositoryGUI, ilAdministrationGUI, ilObjPluginDispatchGUI, ilLMEditorGUI
 * @ilCtrl_Calls      ilObjEtherCalcGUI: ilPermissionGUI, ilInfoScreenGUI, ilObjectCopyGUI, ilCommonActionDispatcherGUI
 */
class ilObjEtherCalcGUI extends ilObjectPluginGUI
{
    /**
     * @var ilObjEtherCalc|ilObject|null
     */
    protected ?ilObject $object = null;
    protected ilEtherCalcConfig $config;
    protected ilTabsGUI $tabs;
    protected ilCtrl $ctrl;
    protected ilAccessHandler $access;
    protected \ILIAS\UI\Factory $ui_factory;
    protected \ILIAS\UI\Renderer $ui_renderer;

    protected function afterConstructor(): void
    {
        global $DIC;
        $this->tabs = $DIC->tabs();
        $this->access = $DIC->access();
        $this->ctrl = $DIC->ctrl();
        $this->ui_factory = $DIC->ui()->factory();
        $this->ui_renderer = $DIC->ui()->renderer();

        $this->config = ilEtherCalcConfig::getInstance();
    }

    final public function getType(): string
    {
        return 'xetc';
    }

    /**
     * @throws ilObjectException
     */
    public function performCommand(string $cmd): void
    {
        global $DIC;
        $DIC->globalScreen()->tool()->context()->claim()->repository();
        switch ($cmd) {
            case 'create':
            case 'editProperties':
            case 'updateProperties':
                $this->checkPermission('write');
                $this->$cmd();
                break;

            case 'showContent':
                $this->checkPermission('read');
                $this->$cmd();
                break;
        }
    }

    public function getAfterCreationCmd(): string
    {
        return 'editProperties';
    }

    public function getStandardCmd(): string
    {
        return 'showContent';
    }

    protected function setTabs(): void
    {

        if ($this->access->checkAccess('read', '', $this->object->getRefId())) {
            $this->tabs->addTab('content', $this->txt('content'), $this->ctrl->getLinkTarget($this, 'showContent'));
        }

        $this->addInfoTab();

        if ($this->access->checkAccess('write', '', $this->object->getRefId())) {
            $this->tabs->addTab(
                'properties',
                $this->txt('properties'),
                $this->ctrl->getLinkTarget($this, 'editProperties')
            );
        }

        $this->addPermissionTab();
    }

    public function editProperties(): void
    {
        $this->tabs->activateTab('properties');
        $this->tpl->setContent($this->ui_renderer->render($this->buildPropertiesForm()));
    }

    protected function buildPropertiesForm(): \ILIAS\UI\Component\Input\Container\Form\Form
    {
        $field = $this->ui_factory->input()->field();
        $inputs = [
            'title' => $field->text($this->txt('title'))
                ->withRequired(true)
                ->withValue($this->object->getTitle()),
            'desc' => $field->textarea($this->txt('description'))
                ->withValue((string) $this->object->getDescription()),
            'page_id' => $field->text($this->txt('page_id'))
                ->withDisabled(true)
                ->withValue($this->object->getPageId()),
            'online' => $field->checkbox($this->lng->txt('online'))
                ->withValue((bool) $this->object->getOnline()),
        ];

        if ($this->config->getFullScreen()) {
            $inputs['fullscreen_notice'] = $field->text($this->txt('xetc_fullscreen'))
                ->withDisabled(true)
                ->withValue($this->txt('xetc_fullscreen_global_enabled'));
        } else {
            $inputs['fullscreen'] = $field->checkbox($this->txt('xetc_fullscreen'))
                ->withValue((bool) $this->object->getFullScreenForObject());
        }

        $section = $field->section($inputs, $this->txt('edit_properties'));

        return $this->ui_factory->input()->container()->form()->standard(
            $this->ctrl->getFormAction($this, 'updateProperties'),
            ['properties' => $section]
        );
    }

    public function updateProperties(): void
    {
        global $DIC;
        $this->tabs->activateTab('properties');
        $form = $this->buildPropertiesForm()->withRequest($DIC->http()->request());
        $data = $form->getData();
        if (is_array($data)) {
            $fields = $data['properties'];
            $this->object->setTitle((string) $fields['title']);
            $this->object->setDescription((string) $fields['desc']);
            $this->object->setOnline((bool) $fields['online']);
            if (!$this->config->getFullScreen()) {
                $this->object->setFullScreenForObject((int) $fields['fullscreen']);
            }
            $this->object->update();
            $this->tpl->setOnScreenMessage('success', $this->lng->txt('msg_obj_modified'), true);
            $this->ctrl->redirect($this, 'editProperties');
        }

        $this->tpl->setContent($this->ui_renderer->render($form));
    }

    public function showContent(): void
    {
        $my_tpl = new ilTemplate("tpl.exp.html", true, true, $this->plugin->getDirectory());

        $my_tpl->setVariable('URL', $this->config->getUrl());
        $my_tpl->setVariable('PAGE_ID', $this->object->getPageId());
        $my_tpl->setVariable('IFRAME_TITLE', $this->txt('xetc_iframe_title'));

        if ($this->config->getFullScreen() || $this->object->getFullScreenForObject()) {
            $my_tpl->setVariable('ETHERCALC_ID', 'ilEtherCalcPluginFullScreen');
        } else {
            $my_tpl->setVariable('ETHERCALC_ID', 'ilEtherCalcPlugin');
        }

        $this->tabs->activateTab('content');
        $this->tpl->setContent($my_tpl->get());
    }

}
