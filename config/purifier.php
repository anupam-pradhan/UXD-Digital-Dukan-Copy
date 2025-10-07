<?php
// config/purifier.php
return [
    'settings' => [
        'default' => [
            'HTML.Doctype'           => 'HTML 4.01 Transitional', // supported doctype
            'Cache.SerializerPath'   => storage_path('app/purifier'),
        ],

        // Strict profile for AI-generated HTML blocks
        'uxd_ai_html' => [
            'HTML.Doctype' => 'HTML 4.01 Transitional',
            'Cache.SerializerPath' => storage_path('app/purifier'),

            // Add img and its required attributes
            'HTML.Allowed' => 'div,p,strong,span,img',
            'HTML.AllowedAttributes' =>
                'div.style,p.style,strong.style,span.style,' .
                'img.src,img.alt,img.title,img.width,img.height',

            'CSS.AllowedProperties' => implode(',', [
                'font-size','line-height','color','margin',
                'font-weight','letter-spacing','text-align','white-space',
            ]),

            // Allow http/https image URLs (keep data: blocked unless you need it)
            'URI.DisableExternalResources' => false,
            'URI.DisableResources' => false,
            'URI.AllowedSchemes' => ['http' => true, 'https' => true],

            'AutoFormat.AutoParagraph' => false,
            'AutoFormat.RemoveEmpty' => true,
            'AutoFormat.Linkify' => false,
            'HTML.Trusted' => false,

            'HTML.DefinitionID' => 'uxd_ai_html_v2',
            'HTML.DefinitionRev' => 2,
        ],

    ],
];
