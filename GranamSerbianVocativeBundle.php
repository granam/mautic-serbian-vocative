<?php
namespace MauticPlugin\GranamSerbianVocativeBundle;

use Mautic\PluginBundle\Bundle\PluginBundleBase;

class GranamSerbianVocativeBundle extends PluginBundleBase
{
    /** An older Mautic does not load the plugin then; it would mix up names in emails sent in batches. */
    public const MINIMUM_MAUTIC_VERSION = '5.2.0';
}
