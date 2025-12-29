<?php
/**
 * eSauti Admin Controller
 * Admin menu tab controller
 */

use ToolsCore as Tools;

class AdminEsautiController extends ModuleAdminController
{
    public function __construct()
    {
        parent::__construct();

        // Redirect to module configuration page
        $module = Module::getInstanceByName('ps_esauti');
        if ($module && $module->active) {
            Tools::redirectAdmin(
                $this->context->link->getAdminLink('AdminModules', true) .
                '&configure=ps_esauti&tab_module=advertising_marketing&module_name=ps_esauti'
            );
        }
    }
}

