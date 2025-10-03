<?php

namespace MovieBooking\Services;

use PDO;
use Exception;

class I18nService
{
    private $db;
    private $defaultLocale = 'en';
    private $currentLocale = 'en';
    private $translations = [];

    public function __construct($database)
    {
        $this->db = $database;
        $this->loadTranslations();
    }

    /**
     * Set current locale
     */
    public function setLocale($locale)
    {
        $this->currentLocale = $locale;
        $this->loadTranslations();
    }

    /**
     * Get current locale
     */
    public function getCurrentLocale()
    {
        return $this->currentLocale;
    }

    /**
     * Get translation for a key
     */
    public function translate($key, $params = [], $context = 'UI')
    {
        $translation = $this->getTranslation($key, $context);
        
        if (!$translation) {
            // Fallback to default locale
            if ($this->currentLocale !== $this->defaultLocale) {
                $originalLocale = $this->currentLocale;
                $this->setLocale($this->defaultLocale);
                $translation = $this->getTranslation($key, $context);
                $this->setLocale($originalLocale);
            }
            
            // If still not found, return the key
            if (!$translation) {
                return $key;
            }
        }

        // Replace parameters
        if (!empty($params)) {
            foreach ($params as $param => $value) {
                $translation = str_replace('{' . $param . '}', $value, $translation);
            }
        }

        return $translation;
    }

    /**
     * Get translation with fallback
     */
    private function getTranslation($key, $context = 'UI')
    {
        // Check current locale first
        if (isset($this->translations[$this->currentLocale][$context][$key])) {
            return $this->translations[$this->currentLocale][$context][$key];
        }

        // Check without context
        if (isset($this->translations[$this->currentLocale][''][$key])) {
            return $this->translations[$this->currentLocale][''][$key];
        }

        return null;
    }

    /**
     * Load translations from database
     */
    private function loadTranslations()
    {
        try {
            $translations = $this->db->fetchAll("
                SELECT locale, translation_key, translation_value, context
                FROM translations
                WHERE locale = ?
                ORDER BY context, translation_key
            ", [$this->currentLocale]);

            $this->translations[$this->currentLocale] = [];
            
            foreach ($translations as $translation) {
                $context = $translation['context'] ?: '';
                $this->translations[$this->currentLocale][$context][$translation['translation_key']] = $translation['translation_value'];
            }

        } catch (Exception $e) {
            // If database fails, use empty translations
            $this->translations[$this->currentLocale] = [];
        }
    }

    /**
     * Add or update translation
     */
    public function setTranslation($key, $value, $locale = null, $context = 'UI')
    {
        $locale = $locale ?: $this->currentLocale;

        try {
            $this->db->query("
                INSERT INTO translations (locale, translation_key, translation_value, context)
                VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE translation_value = VALUES(translation_value)
            ", [$locale, $key, $value, $context]);

            // Update local cache
            $this->translations[$locale][$context][$key] = $value;

            return [
                'success' => true,
                'message' => 'Translation saved successfully'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get all translations for a locale
     */
    public function getAllTranslations($locale = null)
    {
        $locale = $locale ?: $this->currentLocale;

        return $this->db->fetchAll("
            SELECT translation_key, translation_value, context
            FROM translations
            WHERE locale = ?
            ORDER BY context, translation_key
        ", [$locale]);
    }

    /**
     * Get available locales
     */
    public function getAvailableLocales()
    {
        $locales = $this->db->fetchAll("
            SELECT DISTINCT locale FROM translations
            ORDER BY locale
        ");

        return array_column($locales, 'locale');
    }

    /**
     * Delete translation
     */
    public function deleteTranslation($key, $locale = null, $context = 'UI')
    {
        $locale = $locale ?: $this->currentLocale;

        try {
            $this->db->query("
                DELETE FROM translations 
                WHERE locale = ? AND translation_key = ? AND context = ?
            ", [$locale, $key, $context]);

            // Update local cache
            unset($this->translations[$locale][$context][$key]);

            return [
                'success' => true,
                'message' => 'Translation deleted successfully'
            ];

        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Get translation statistics
     */
    public function getTranslationStats()
    {
        $stats = $this->db->fetchAll("
            SELECT 
                locale,
                COUNT(*) as total_translations,
                COUNT(CASE WHEN context = 'UI' THEN 1 END) as ui_translations,
                COUNT(CASE WHEN context = 'EMAIL' THEN 1 END) as email_translations,
                COUNT(CASE WHEN context = '' OR context IS NULL THEN 1 END) as general_translations
            FROM translations
            GROUP BY locale
            ORDER BY locale
        ");

        return $stats;
    }

    /**
     * Export translations to JSON
     */
    public function exportTranslations($locale = null)
    {
        $locale = $locale ?: $this->currentLocale;
        $translations = $this->getAllTranslations($locale);

        $export = [];
        foreach ($translations as $translation) {
            $context = $translation['context'] ?: 'general';
            $export[$context][$translation['translation_key']] = $translation['translation_value'];
        }

        return json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Import translations from JSON
     */
    public function importTranslations($jsonData, $locale = null)
    {
        $locale = $locale ?: $this->currentLocale;
        $data = json_decode($jsonData, true);

        if (!$data) {
            return [
                'success' => false,
                'message' => 'Invalid JSON data'
            ];
        }

        $imported = 0;
        $errors = 0;

        try {
            $this->db->getConnection()->beginTransaction();

            foreach ($data as $context => $translations) {
                $context = $context === 'general' ? '' : $context;
                
                foreach ($translations as $key => $value) {
                    $result = $this->setTranslation($key, $value, $locale, $context);
                    if ($result['success']) {
                        $imported++;
                    } else {
                        $errors++;
                    }
                }
            }

            $this->db->getConnection()->commit();

            return [
                'success' => true,
                'message' => "Imported {$imported} translations with {$errors} errors"
            ];

        } catch (Exception $e) {
            $this->db->getConnection()->rollBack();
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Helper function for templates
     */
    public static function t($key, $params = [], $context = 'UI')
    {
        global $i18n;
        return $i18n ? $i18n->translate($key, $params, $context) : $key;
    }
}
