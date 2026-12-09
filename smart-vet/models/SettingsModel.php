<?php

/**
 * Model for the "site_settings" table.
 * There is always exactly ONE row (id_setting = 1): the admin edits it
 * from backoffice/settings.php, and every page reads it to pick its
 * colors, its fonts, and the real support email/phone to display.
 */
class SettingsModel
{
    private PDO $pdo;

    /** used if the database row is somehow missing, so the site never crashes */
    private const DEFAULTS = [
        'site_tagline' => 'Pet care in one place: your animals, veterinarians, adoption and stores.',
        'support_email' => 'support@smartvet.tn',
        'support_phone' => '+216 70 123 456',
        'color_primary' => '#103040',
        'color_accent' => '#2f7d8c',
        'color_gold' => '#c0a050',
        'font_heading' => 'Poppins',
        'font_body' => 'Inter',
        'site_logo' => 'assets/img/smart-vet.png',
        'hero_photo' => 'assets/img/smart-vet.png',
    ];

    /** fonts the admin is allowed to pick from (kept to a short, reliable Google Fonts list) */
    public const FONT_CHOICES = ['Inter', 'Poppins', 'Nunito', 'Work Sans', 'Rubik', 'Source Sans 3'];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function get(): array
    {
        try {
            $stmt = $this->pdo->query('SELECT * FROM site_settings WHERE id_setting = 1');
            $row = $stmt->fetch();
        } catch (PDOException $e) {
            // The public service pages still render on databases that have not
            // had the optional Smart Vet settings table installed yet.
            return self::DEFAULTS;
        }
        if ($row === false) {
            return self::DEFAULTS;
        }
        // fill in any column that might be empty with the default, so the page never prints "null"
        foreach (self::DEFAULTS as $key => $default) {
            if (empty($row[$key])) {
                $row[$key] = $default;
            }
        }
        return $row;
    }

    public function update(array $d): void
    {
        $sql = 'UPDATE site_settings SET
                    site_tagline = :site_tagline,
                    support_email = :support_email,
                    support_phone = :support_phone,
                    color_primary = :color_primary,
                    color_accent = :color_accent,
                    color_gold = :color_gold,
                    font_heading = :font_heading,
                    font_body = :font_body,
                    site_logo = :site_logo,
                    hero_photo = :hero_photo
                WHERE id_setting = 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'site_tagline' => $d['site_tagline'],
            'support_email' => $d['support_email'],
            'support_phone' => $d['support_phone'],
            'color_primary' => $d['color_primary'],
            'color_accent' => $d['color_accent'],
            'color_gold' => $d['color_gold'],
            'font_heading' => $d['font_heading'],
            'font_body' => $d['font_body'],
            'site_logo' => $d['site_logo'],
            'hero_photo' => $d['hero_photo'],
        ]);
    }
}
