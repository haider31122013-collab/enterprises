<?php
declare(strict_types=1);

/**
 * Default values for site_settings so the storefront always renders cleanly even before migration runs.
 */
function default_site_settings(): array
{
    return [
        // Branding & Global
        'site_name' => 'Resources Enterprises',
        'header_tagline' => 'Kitchen knives from Wazirabad, Pakistan',
        'title_suffix' => 'Resources Enterprises',
        'footer_brand_heading' => 'Resources Enterprises',
        'footer_brand_description' => 'Resources Enterprises connects buyers with kitchen knife makers in Wazirabad, Punjab, Pakistan, supplying chef, utility, paring and steak knives with clear specifications.',
        'footer_head_office' => '[CONFIRM head office address]',
        'footer_sourcing_office' => 'Wazirabad, Punjab, Pakistan',
        'footer_phone' => '0316 4169611',
        'footer_whatsapp' => '+92 316 4169611',
        'footer_email' => 'resourceent.operations@gmail.com',
        'footer_business_hours' => 'Monday — Saturday | 9:00 AM — 6:00 PM (PKT)',
        'footer_legal_line' => '© ' . date('Y') . ' Resources Enterprises.',
        'footer_registration_note' => '[CONFIRM legal name and registration]',

        // Feature toggles
        'show_customer_accounts' => '1',
        'require_email_verification' => '0',
        'show_testimonials' => '0',
        'show_product_reviews' => '1',
        'show_quote_currency_note' => '1',
        'quote_currency_note_text' => 'For USD or GBP pricing and shipping, request a quote.',
        'cart_button_label' => 'Add to cart',

        // Social media (empty = hidden automatically per DEV-T11)
        'social_instagram' => 'https://www.instagram.com/resource_enterprises_official?igsh=MXU1Zm5ua2lvMmI3bg==',
        'social_threads' => 'https://www.threads.com/@resource_enterprises_official',
        'social_tiktok' => 'https://www.tiktok.com/@resource_enterprises_off?_r=1&_t=ZS-95YObJbRoG8',
        'social_facebook' => 'https://www.facebook.com/share/1CEEnBXnXw/',
        'social_linkedin' => 'https://www.linkedin.com/company/resources-ent/',
        'social_whatsapp' => 'https://wa.me/923164169611',

        // Homepage content
        'home_seo_title' => 'Kitchen Knives from Wazirabad, Pakistan | Resources Enterprises',
        'home_seo_desc' => 'Chef, santoku and steak knives from Wazirabad, Pakistan. Clear specifications on every product and direct quotes for bulk orders.',
        'home_hero_h1' => 'Kitchen knives from Wazirabad, Pakistan',
        'home_hero_tagline' => 'Kitchen knives from Wazirabad, Pakistan',
        'home_hero_intro' => 'A small, clearly described range of kitchen knives and cutting tools. Every product page lists the blade length, handle, weight and exactly what is included.',
        'home_hero_cta1_text' => 'Shop kitchen knives',
        'home_hero_cta1_url' => 'kitchen-knives',
        'home_hero_cta2_text' => 'Request a bulk quote',
        'home_hero_cta2_url' => 'corporate-orders.php',
        'home_show_why_section' => '1',
        'home_why_eyebrow' => 'Origin & Craft',
        'home_why_heading' => 'Why buy from Wazirabad',
        'home_why_text' => 'Wazirabad in Punjab has a long history of knife making and is one of Pakistan\'s main centres of cutlery manufacturing. Resources Enterprises works with knife makers there. [CONFIRM: describe how products are made, for example our own workshop or a named partner workshop in Wazirabad.]',
        'home_why_image' => '',
        'home_why_image_alt' => 'Knife workshop in Wazirabad, Pakistan',
        'home_show_legacy_sections' => '0',
        'home_empty_featured_text' => 'Our first products are coming soon. Ask us about any item on WhatsApp.',
        'home_bulk_eyebrow' => 'B2B & Gifting',
        'home_bulk_heading' => 'Corporate and bulk orders',
        'home_bulk_text' => 'We supply kitchen knives for companies, hotels, restaurants, schools and gifting.',
        'home_bulk_cta_text' => 'Request a bulk quote',
        'home_faqs_json' => json_encode([
            [
                'q' => 'How do I order?',
                'a' => 'Add items to your cart and check out. For bulk or custom orders, use the Corporate Orders page or message us on WhatsApp.',
            ],
            [
                'q' => 'Where are your knives made?',
                'a' => 'In Wazirabad, Punjab, Pakistan. [CONFIRM: workshop or partner details, and whether every product is made there.]',
            ],
            [
                'q' => 'Do you ship internationally?',
                'a' => '[CONFIRM countries.] Delivery times, shipping costs and import duties are explained on our Shipping page.',
            ],
            [
                'q' => 'Can I order custom quantities or engraving?',
                'a' => 'Yes, for corporate and bulk orders. Minimum quantities apply. [CONFIRM minimum order quantity.]',
            ],
            [
                'q' => 'What is your return policy?',
                'a' => 'See our Returns page for full details.',
            ],
        ], JSON_UNESCAPED_UNICODE),

        // About Page (4.3)
        'about_seo_title' => 'About Resources Enterprises | Wazirabad, Pakistan',
        'about_seo_desc' => 'Who we are, how we work with knife makers in Wazirabad, and how we support buyers.',
        'about_h1' => 'About Resources Enterprises',
        'about_opening' => 'Resources Enterprises connects buyers with the kitchen knife makers of Wazirabad, Punjab, Pakistan, and supplies kitchen knives and cutting tools to customers in Pakistan and abroad.',
        'about_legal_note' => '[CONFIRM legal status, country of registration, and year established]',
        'about_how_we_work' => 'We keep our range small on purpose. A product is listed only when we have seen a sample, the maker has confirmed its specifications in writing, and we can supply it at a stated price.',
        'about_specifications' => 'We publish specifications as the maker states them. If a detail is not confirmed, it is not published.',
        'about_communication' => 'We answer every enquiry ourselves. Typical reply time: within one working day.',
        'about_mission' => 'To make well-made kitchen knives from Wazirabad easy to buy, with clear information, honest pricing and fair returns.',
        'about_image' => '',
        'about_image_alt' => 'Resources Enterprises knife workshop in Wazirabad, Pakistan',

        // Corporate Orders Page (4.6)
        'corp_seo_title' => 'Corporate and Bulk Knife Orders | Resources Enterprises',
        'corp_seo_desc' => 'Bulk and engraved kitchen knife orders for companies, hotels and gifting. Send your quantity for a quote.',
        'corp_h1' => 'Corporate and bulk orders',
        'corp_intro' => 'We supply kitchen knives for companies, hotels, restaurants, schools and gifting.',
        'corp_options' => '[CONFIRM: branded packaging, engraving, custom sets]',
        'corp_moq' => '[CONFIRM minimum order quantity]',
        'corp_lead_time' => '[CONFIRM lead time after payment]',
        'corp_reply_time' => 'one working day',
        'corp_recipient_email' => 'resourceent.operations@gmail.com',
        'corp_success_msg' => 'Thank you. We have received your bulk quote request and will reply shortly.',

        // Contact Page (4.8)
        'contact_seo_title' => 'Contact Resources Enterprises | Wazirabad, Pakistan',
        'contact_seo_desc' => 'Send an enquiry, order request or bulk quote. We reply on WhatsApp or email.',
        'contact_h1' => 'Contact us',
        'contact_intro' => 'Send us a question, an order request or a bulk quote. We reply on WhatsApp or email within one working day.',

        // Shipping, Returns, Terms, Privacy (4.9)
        'shipping_seo_title' => 'Shipping Information | Resources Enterprises',
        'shipping_seo_desc' => 'Destinations, delivery times, and how import duties work for international orders.',
        'shipping_updated_date' => date('F j, Y'),
        'shipping_content' => '<p>[CONFIRM countries shipped to and courier options.]</p><p><strong>Import duties and taxes:</strong> Some countries charge import duties or taxes when a parcel arrives. These are set by the destination country, are not included in our prices, and are paid by the buyer.</p><p><strong>Damaged in transit:</strong> Please contact us promptly with photos of the item and the outer packaging.</p>',

        'returns_seo_title' => 'Returns and Refund Policy | Resources Enterprises',
        'returns_seo_desc' => 'How to start a return, what is covered, and how refunds are processed.',
        'returns_updated_date' => date('F j, Y'),
        'returns_content' => '<p><strong>Faulty or damaged items:</strong> Contact us with your order number and photos by email or WhatsApp. We will review and arrange a replacement or refund.</p><p><strong>Wrong item received:</strong> We will replace it at our cost.</p><p><strong>Custom and engraved items:</strong> Custom and engraved items cannot be returned unless faulty.</p><p><strong>How to start a return:</strong> Send your order number and photos by email or WhatsApp. Do not send any item back until we confirm the return in writing.</p>',

        'terms_seo_title' => 'Terms of Use | Resources Enterprises',
        'terms_seo_desc' => 'Terms of use for Resources Enterprises website.',
        'terms_published' => '0',
        'terms_updated_date' => date('F j, Y'),
        'terms_content' => '<p>These Terms of Use are currently being finalised with legal review. For order or bulk enquiries, please contact us directly.</p>',

        'privacy_seo_title' => 'Privacy Policy | Resources Enterprises',
        'privacy_seo_desc' => 'How Resources Enterprises collects, uses and protects personal information.',
        'privacy_updated_date' => date('F j, Y'),
        'privacy_content' => '<p>Resources Enterprises collects only the information needed to process orders and enquiries: your name, email address, phone/WhatsApp number, shipping address, and order details.</p><p>We use essential session cookies for cart and login functionality and never sell your personal data to third parties. For privacy questions or data deletion requests, contact us using our listed email or WhatsApp.</p>',

        // SEO, OG, Analytics, SMTP
        'og_default_image' => 'logo/logo.png',
        'ga4_measurement_id' => '',
        'gsc_verification_meta' => '',
        'notification_email' => 'resourceent.operations@gmail.com',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_user' => '',
        'smtp_pass' => '',
        'smtp_encryption' => 'tls',
        'smtp_from_name' => 'Resources Enterprises',
    ];
}

/**
 * Load all site settings (cached statically during request; call with $refresh = true after update).
 */
function get_all_settings(PDO $pdo, bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $defaults = default_site_settings();
    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        $cache = array_merge($defaults, is_array($rows) ? $rows : []);
    } catch (Throwable) {
        $cache = $defaults;
    }

    return $cache;
}

/**
 * Get a single site setting.
 */
function site_setting(string $key, string $default = ''): string
{
    global $pdo;
    if (!($pdo instanceof PDO)) {
        $defs = default_site_settings();
        return $defs[$key] ?? $default;
    }
    $all = get_all_settings($pdo);
    return array_key_exists($key, $all) ? (string) $all[$key] : $default;
}

/**
 * Get a boolean site setting ('1' / 'true' / 'yes' => true).
 */
function site_setting_bool(string $key, bool $default = false): bool
{
    $val = strtolower(trim(site_setting($key, $default ? '1' : '0')));
    return in_array($val, ['1', 'true', 'yes', 'on'], true);
}

/**
 * Insert or update a site setting and refresh cache.
 */
function update_site_setting(PDO $pdo, string $key, string $value, string $group = 'general'): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO site_settings (setting_key, setting_value, setting_group, updated_at)
         VALUES (:k, :v, :g, NOW())
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group), updated_at = NOW()'
    );
    $stmt->execute([':k' => $key, ':v' => $value, ':g' => $group]);
    get_all_settings($pdo, true);
}

/**
 * Check if a string contains an unconfirmed [CONFIRM...] placeholder.
 * Public pages hide blocks/sentences containing unconfirmed placeholders (DEV-W1 & Go-Live Checklist).
 */
function is_placeholder_confirm(?string $text): bool
{
    if ($text === null || trim($text) === '') {
        return true;
    }
    return stripos($text, '[CONFIRM') !== false;
}

/**
 * Return text only if it is confirmed (contains no [CONFIRM...] placeholder), otherwise empty string.
 * Strips partial "[CONFIRM...]" inline hints if mixed with confirmed sentences.
 */
function confirmed_text_or_empty(?string $text): string
{
    if ($text === null) {
        return '';
    }
    $clean = preg_replace('/\[CONFIRM[^\]]*\]/i', '', $text);
    $clean = trim((string) preg_replace('/\s{2,}/', ' ', (string) $clean));
    if ($clean === '' || $clean === '<p></p>') {
        return '';
    }
    return $clean;
}

/**
 * Resolve product image safely for public display:
 * Blocks stock image library URLs (images.unsplash.com) per DEV-I1 and returns null when missing so DEV-I2 placeholder shows.
 */
function public_product_image(?string $imageUrl): ?string
{
    $imageUrl = trim((string) $imageUrl);
    if ($imageUrl === '') {
        return null;
    }
    if (stripos($imageUrl, 'images.unsplash.com') !== false) {
        return null;
    }
    return $imageUrl;
}

/**
 * Fetch active (or all) categories formatted as a 2-level tree with product counts.
 */
function get_category_tree(PDO $pdo, bool $activeOnly = true): array
{
    try {
        $where = $activeOnly ? "WHERE c.status = 'active' AND c.is_draft = 0" : '';
        $sql = "SELECT c.*,
                (
                    SELECT COUNT(DISTINCT p.id)
                    FROM products p
                    LEFT JOIN product_categories pc ON pc.product_id = p.id
                    WHERE p.active = 1 AND p.is_draft = 0
                      AND (
                          pc.category_id = c.id
                          OR p.category = c.name
                          OR p.subcategory = c.name
                          OR (c.slug = 'kitchen-knives' AND p.category = 'Cutlery')
                      )
                ) AS product_count
                FROM categories c
                {$where}
                ORDER BY c.sort_order ASC, c.name ASC";

        $rows = $pdo->query($sql)->fetchAll();
        $parents = [];
        $childrenByParent = [];

        foreach ($rows as $row) {
            if (empty($row['parent_id'])) {
                $row['children'] = [];
                $parents[(int) $row['id']] = $row;
            } else {
                $childrenByParent[(int) $row['parent_id']][] = $row;
            }
        }

        foreach ($childrenByParent as $pid => $kids) {
            if (isset($parents[$pid])) {
                $parents[$pid]['children'] = $kids;
            } elseif (!$activeOnly) {
                // Orphaned child fallback in admin view
                foreach ($kids as $k) {
                    $k['children'] = [];
                    $parents[(int) $k['id']] = $k;
                }
            }
        }

        return array_values($parents);
    } catch (Throwable) {
        return [];
    }
}

/**
 * Fetch a category row by slug or name.
 */
function find_category(PDO $pdo, string $slugOrName): ?array
{
    try {
        $stmt = $pdo->prepare('SELECT * FROM categories WHERE slug = :s OR LOWER(name) = LOWER(:n) LIMIT 1');
        $stmt->execute([':s' => $slugOrName, ':n' => $slugOrName]);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (Throwable) {
        return null;
    }
}

/**
 * Build breadcrumb items for category/subcategory/product pages.
 */
function build_breadcrumbs(PDO $pdo, ?array $category = null, ?array $product = null): array
{
    $crumbs = [
        ['label' => 'Home', 'url' => url('index.php')],
    ];

    if ($category) {
        if (!empty($category['parent_id'])) {
            $pStmt = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
            $pStmt->execute([(int) $category['parent_id']]);
            $parent = $pStmt->fetch();
            if ($parent) {
                $crumbs[] = [
                    'label' => $parent['name'],
                    'url' => url($parent['slug']),
                ];
            }
        }
        $crumbs[] = [
            'label' => $category['name'],
            'url' => url($category['slug']),
        ];
    }

    if ($product) {
        $crumbs[] = [
            'label' => $product['name'],
            'url' => '',
        ];
    }

    return $crumbs;
}

/**
 * Check url_redirects table and issue 301 redirect if matching old URL/path is found.
 */
function handle_url_redirects(PDO $pdo): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    try {
        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $parsedPath = trim((string) parse_url($rawUri, PHP_URL_PATH), '/');
        $queryString = (string) parse_url($rawUri, PHP_URL_QUERY);

        // Normalize subfolder prefix if running under /enterprise
        $scriptDir = trim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
        if ($scriptDir !== '' && str_starts_with($parsedPath, $scriptDir)) {
            $parsedPath = trim(substr($parsedPath, strlen($scriptDir)), '/');
        }

        $candidates = [];
        if ($queryString !== '') {
            $candidates[] = $parsedPath . '?' . $queryString;
            $candidates[] = $parsedPath . '?' . urldecode($queryString);
        }
        if ($parsedPath !== '') {
            $candidates[] = $parsedPath;
            $candidates[] = '/' . $parsedPath;
        }

        // Handle legacy ?category=Cutlery explicitly too
        if ($parsedPath === 'products.php' && isset($_GET['category'])) {
            $catParam = strtolower(trim((string) $_GET['category']));
            if ($catParam === 'cutlery') {
                header('Location: ' . url('kitchen-knives'), true, 301);
                exit;
            }
        }

        if ($candidates === []) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($candidates), '?'));
        $stmt = $pdo->prepare("SELECT new_path, status_code FROM url_redirects WHERE old_path IN ($placeholders) LIMIT 1");
        $stmt->execute($candidates);
        $redir = $stmt->fetch();

        if ($redir && !empty($redir['new_path'])) {
            $target = str_contains($redir['new_path'], '://') ? $redir['new_path'] : url(ltrim($redir['new_path'], '/'));
            header('Location: ' . $target, true, (int) ($redir['status_code'] ?: 301));
            exit;
        }
    } catch (Throwable) {
        // Skip silently if redirects table missing
    }
}
