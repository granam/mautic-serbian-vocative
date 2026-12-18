<?php
namespace MauticPlugin\GranamSerbianVocativeBundle\Core\DependencyInjection;

use MauticPlugin\GranamSerbianVocativeBundle\Core\EventListener\ConfigSubscriber;
use MauticPlugin\GranamSerbianVocativeBundle\Core\EventListener\DynamicContentSubscriber;
use MauticPlugin\GranamSerbianVocativeBundle\Core\EventListener\EmailSubscriber;
use MauticPlugin\GranamSerbianVocativeBundle\Core\Form\MainLanguageType;
use MauticPlugin\GranamSerbianVocativeBundle\Core\Language\Language;
use MauticPlugin\GranamSerbianVocativeBundle\Core\Language\LanguageResolver;
use MauticPlugin\GranamSerbianVocativeBundle\Core\Shortcode\ShortcodeConverter;
use MauticPlugin\GranamSerbianVocativeBundle\Core\Shortcode\ShortcodeParser;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_locator;

class VocativeServices
{
    /**
     * @param string $languageCode by ISO 639-1
     * @param class-string<Language> $languageClass
     */
    public static function register(ContainerConfigurator $configurator, string $languageCode, string $languageClass): void
    {
        $prefix = "plugin.vocative_$languageCode"; // own for each plugin, otherwise the last one would replace the others
        $services = $configurator->services()->defaults()->public();

        $services->set("$prefix.language", $languageClass)
            ->tag(LanguageResolver::LANGUAGE_TAG, [LanguageResolver::LANGUAGE_TAG_ATTRIBUTE => $languageCode]);

        $services->set("$prefix.language_resolver", LanguageResolver::class)
            ->arg('$ownLanguage', $languageCode)
            ->arg('$installedLanguages', tagged_locator(
                LanguageResolver::LANGUAGE_TAG,
                LanguageResolver::LANGUAGE_TAG_ATTRIBUTE
            ))
            ->arg('$coreParametersHelper', service('mautic.helper.core_parameters'));

        $services->set("$prefix.shortcode_parser", ShortcodeParser::class);

        $services->set("$prefix.shortcode_converter", ShortcodeConverter::class)
            ->arg('$language', service("$prefix.language"))
            ->arg('$languageResolver', service("$prefix.language_resolver"))
            ->arg('$shortcodeParser', service("$prefix.shortcode_parser"));

        $services->set("$prefix.email_subscriber", EmailSubscriber::class)
            ->arg('$shortcodeConverter', service("$prefix.shortcode_converter"))
            ->tag('kernel.event_subscriber');

        $services->set("$prefix.dynamic_content_subscriber", DynamicContentSubscriber::class)
            ->arg('$shortcodeConverter', service("$prefix.shortcode_converter"))
            ->tag('kernel.event_subscriber');

        $services->set("$prefix.config_subscriber", ConfigSubscriber::class)
            ->arg('$languageResolver', service("$prefix.language_resolver"))
            ->tag('kernel.event_subscriber');

        $services->set("$prefix.main_language_type", MainLanguageType::class)
            ->arg('$languageResolver', service("$prefix.language_resolver"))
            ->tag('form.type');
    }
}
