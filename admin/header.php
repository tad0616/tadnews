<?php
/**
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 * @copyright    XOOPS Project (https://xoops.org)
 * @license      http://www.fsf.org/copyleft/gpl.html GNU public license
 * @package
 * @since        2.5.0
 * @author
 * @version      $Id $
 **/
require_once dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (file_exists(dirname(__DIR__) . '/preloads/autoloader.php')) {
    require_once dirname(__DIR__) . '/preloads/autoloader.php';
}
xoops_loadLanguage('main', $xoopsModule->getVar('dirname'));

if (!isset($xoopsTpl) || !is_object($xoopsTpl)) {
    require_once XOOPS_ROOT_PATH . '/class/template.php';
    $xoopsTpl = new \XoopsTpl();
}

xoops_cp_header();

// Define Stylesheet and JScript
$mod_dir    = $xoopsModule->getVar('dirname');
$mod_css_v  = @filemtime(XOOPS_ROOT_PATH . "/modules/{$mod_dir}/css/module.css") ?: 1;
$adm_css_v  = @filemtime(XOOPS_ROOT_PATH . "/modules/{$mod_dir}/css/admin.css") ?: 1;
$xoTheme->addStylesheet('modules/tadtools/css/iconize.css');
$xoTheme->addStylesheet(XOOPS_URL . "/modules/tadtools/css/xoops_adm{$_SESSION['bootstrap']}.css");
$xoTheme->addStylesheet("modules/{$mod_dir}/css/module.css?v={$mod_css_v}");
if ($xoopsModuleConfig['use_table_shadow']) {
    $mod_css2_v = @filemtime(XOOPS_ROOT_PATH . "/modules/{$mod_dir}/css/module2.css") ?: 1;
    $xoTheme->addStylesheet("modules/{$mod_dir}/css/module2.css?v={$mod_css2_v}");
}
$xoTheme->addStylesheet("modules/{$mod_dir}/css/admin.css?v={$adm_css_v}");
//$xoTheme->addScript("browse.php?Frameworks/jquery/jquery.js");
//$xoTheme->addScript("browse.php?modules/" . $xoopsModule->getVar("dirname") . "/js/admin.js");

$tadnews_adm = true;
