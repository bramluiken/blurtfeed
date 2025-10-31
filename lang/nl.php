<?php

/**
 * Nederlandse taalbestand voor BlurtFeed
 *
 * Alle UI teksten en emoji's kunnen hier aangepast worden.
 * Gebruik dubbele aanhalingstekens voor emoji's zodat ze correct worden weergegeven.
 */

return [
    // ========================================
    // EMOJI'S
    // ========================================
    'emoji' => [
        'heart' => '❤️',
        // Voeg hier meer emoji's toe indien nodig
    ],

    // ========================================
    // NAVIGATIE
    // ========================================
    'nav' => [
        'feed' => 'Feed',
        'messages' => 'Berichten',
        'notifications' => 'Meldingen',
        'identity' => 'Identiteit',
        'admin' => 'Beheer',
        'logout' => 'Uitloggen',
        'menu_open' => 'Menu',
        'menu_close' => 'Sluit menu',
    ],

    // ========================================
    // SITE INFORMATIE
    // ========================================
    'site' => [
        'bio' => 'Welkom op BlurtFeed. Een plek voor korte berichten en gesprekken.',
    ],

    // ========================================
    // PORTRAIT SETTINGS
    // ========================================
    'portrait' => [
        'photo_url' => 'https://placebear.com/200/300',  // Three-quarter portrait URL
        'photo_width' => '200',             // Werkelijke breedte van de foto in pixels
        'photo_height' => '300',            // Werkelijke hoogte van de foto in pixels
        'avatar_size' => '120',             // Grootte van de cirkel in pixels (rest wordt automatisch berekend)
    ],

    // ========================================
    // PAGINA TITELS
    // ========================================
    'page' => [
        'feed' => 'Feed',
        'blurt' => 'Blurt',
        'notifications' => 'Meldingen',
        'messages' => 'Berichten',
        'identity' => 'Identiteit',
        'admin' => 'Beheer',
        'site_name' => 'BlurtFeed',
    ],

    // ========================================
    // ALGEMENE UI ELEMENTEN
    // ========================================
    'ui' => [
        // Site header
        'site_title' => 'BlurtFeed',

        // Knoppen
        'edit' => 'Bewerken',
        'delete' => 'Verwijderen',
        'save' => 'Opslaan',
        'cancel' => 'Annuleren',
        'pin' => 'Vastpinnen',
        'unpin' => 'Losmaken',
        'reply' => 'Reageren',
        'post' => 'Plaatsen',
        'post_blurt' => 'Blurt plaatsen',
        'send' => 'Verificatielink versturen',
        'view' => 'Bekijken',

        // Secties
        'new_blurt' => 'Nieuwe Blurt',
        'your_posts' => 'Jouw Berichten',
        'admin_panel' => 'Beheerpaneel',

        // Formulieren
        'label_name' => 'Naam',
        'label_email' => 'E-mail',
        'label_upload' => 'Afbeeldingen uploaden (optioneel)',

        // Placeholders
        'placeholder_blurt' => "Waar denk je aan?",
        'placeholder_reply' => 'Schrijf een reactie...',

        // Status badges
        'badge_verified' => 'Geverifieerd',
        'badge_unverified' => 'Niet geverifieerd',
        'badge_admin' => 'Beheerder',
        'badge_edited' => '(bewerkt)',

        // Empty states
        'no_notifications' => 'Nog geen meldingen',

        // Reply counts (gebruik :count als placeholder)
        'reply_single' => '1 reactie',
        'reply_plural' => ':count reacties',
        'show_more_replies' => 'Toon :count meer reacties',

        // Admin sectie
        'admin_verify_title' => 'E-mail verifiëren voor nieuw apparaat',
        'admin_verify_description' => 'Verstuur een verificatielink om je account vanaf een ander apparaat te gebruiken.',

        // Berichten (Private Messages)
        'send_private_message' => 'Privé bericht sturen',
        'send_message' => 'Verstuur bericht',
        'message_placeholder' => 'Schrijf je bericht...',
        'no_messages' => 'Nog geen berichten',

        // Identiteit
        'save_identity' => 'Opslaan',
        'email_change_warning' => 'Als je je e-mailadres wijzigt, ontvang je een verificatielink op je nieuwe adres en word je uitgelogd.',
    ],

    // ========================================
    // NOTIFICATIES
    // ========================================
    'notification' => [
        'title' => 'Meldingen',
        'type_reply' => 'heeft gereageerd op je bericht',
        'type_mention' => 'heeft je vermeld',
        'type_reaction' => 'heeft gereageerd op je bericht',
        'type_message' => 'heeft je een privébericht gestuurd',
        'type_generic' => 'heeft iets gedaan met je content',
        'unknown_user' => 'Onbekend',
    ],

    // ========================================
    // TIMESTAMPS (relatieve tijd)
    // ========================================
    'time' => [
        'just_now' => 'zojuist',
        'minute_ago' => ':count minuut geleden',
        'minutes_ago' => ':count minuten geleden',
        'hour_ago' => ':count uur geleden',
        'hours_ago' => ':count uur geleden',
        'day_ago' => ':count dag geleden',
        'days_ago' => ':count dagen geleden',
    ],

    // ========================================
    // HASHTAG FEED
    // ========================================
    'hashtag' => [
        'title_prefix' => '#', // Voor '#tag' weergave
    ],

    // ========================================
    // FOUTMELDINGEN
    // ========================================
    'errors' => [
        'content_required' => 'Inhoud is verplicht',
        'content_too_long' => 'Inhoud is te lang (maximaal :max tekens)',
        'content_too_long_blurt' => 'Inhoud is te lang (maximaal 5000 tekens)',
        'content_too_long_reply' => 'Inhoud is te lang (maximaal 2000 tekens)',
        'rate_limit_exceeded' => 'Je hebt te snel geplaatst. Wacht even voordat je opnieuw post.',
        'name_email_required' => 'Naam en e-mail zijn verplicht',
        'invalid_email' => 'Ongeldig e-mailadres',
        'max_images' => 'Maximaal 4 afbeeldingen toegestaan',
        'invalid_csrf' => 'Ongeldige beveiligingstoken',
        'invalid_token' => 'Ongeldige authenticatietoken',
        'login_required' => 'Je moet ingelogd zijn',
        'upload_error' => 'Fout bij uploaden',
        'file_too_large' => 'Bestand is te groot',
        'invalid_file_type' => 'Ongeldig bestandstype',
        'generic_error' => 'Er is een fout opgetreden. Probeer het opnieuw.',
        'network_error' => 'Verbindingsfout. Controleer je internetverbinding.',
        'server_error' => 'Serverfout. Probeer het later opnieuw.',
    ],
];
