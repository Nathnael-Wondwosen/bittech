<?php

namespace App\Support;

/**
 * Corporate content from the Bittech company profile: who the company is, who it serves and how it works.
 * The four business sectors themselves are Service records, editable in the admin.
 */
final class CompanyProfile
{
    public const ENTITY = 'Private Limited Company (P.L.C.)';

    public const VALUES = [
        ['icon' => 'heroicon-o-scale', 'title' => 'Integrity & Governance', 'text' => 'Uncompromising ethical standards in all commercial activities.'],
        ['icon' => 'heroicon-o-check-badge', 'title' => 'Operational Excellence', 'text' => 'High-caliber technical execution and client-focused strategies.'],
        ['icon' => 'heroicon-o-light-bulb', 'title' => 'Innovation & Growth', 'text' => 'Modern technology adoption and sustainable value creation.'],
    ];

    public const SEGMENTS = [
        ['image' => 'images/journey/addis-skyline.jpg', 'icon' => 'heroicon-o-building-library', 'title' => 'Government Institutions', 'text' => 'Large-scale public sector procurement, fleet supply and rental, plant engineering support and alignment with national economic initiatives.'],
        ['image' => 'images/journey/ethiopia-highlands.jpg', 'icon' => 'heroicon-o-globe-alt', 'title' => 'NGOs', 'text' => 'Reliable field transport and fleet rental, logistics coordination, technical equipment procurement and consultative project execution.'],
        ['image' => 'images/services/investment-consultancy.jpg', 'icon' => 'heroicon-o-presentation-chart-line', 'title' => 'Domestic & Foreign Investors', 'text' => 'End-to-end investment advisory, regulatory navigation, asset acquisition guidance, joint-venture structuring and plant setup support.'],
        ['image' => 'images/services/import-logistics.jpg', 'icon' => 'heroicon-o-building-storefront', 'title' => 'Small & Medium Enterprises', 'text' => 'Flexible vehicle leasing and sales, commercial import assistance, equipment sourcing and business growth consulting.'],
        ['image' => 'images/sections/addis-business-district.jpg', 'icon' => 'heroicon-o-building-office-2', 'title' => 'Private Companies & Projects', 'text' => 'Equipment, imports and vehicles for construction, manufacturing, service and project teams of any size.'],
        ['image' => 'images/journey/bole-airport.jpg', 'icon' => 'heroicon-o-flag', 'title' => 'Embassies & International Organisations', 'text' => 'Dependable transport, procurement support and guidance on local requirements.'],
        ['image' => 'images/journey/entoto-park.jpg', 'icon' => 'heroicon-o-users', 'title' => 'Individuals, Families & Diaspora', 'text' => 'Car rental and purchase, and first-step advice for investing back home.'],
    ];

    public const ADVANTAGES = [
        ['icon' => 'heroicon-o-map', 'title' => 'Localized Expertise', 'text' => 'Deep insight into Ethiopian commercial regulations, market dynamics and regional trade networks.'],
        ['icon' => 'heroicon-o-squares-plus', 'title' => 'Multi-Sector Synergy', 'text' => 'Industrial machinery, legal and investment advisory, and automotive fleet solutions under one roof.'],
        ['icon' => 'heroicon-o-arrow-path', 'title' => 'End-to-End Execution', 'text' => 'Complete lifecycle management, from first consultation and procurement to delivery and maintenance support.'],
    ];

    public const METHOD = [
        ['title' => 'Discovery & Analysis', 'text' => 'We evaluate technical, operational and regulatory requirements to set clear objectives.'],
        ['title' => 'Strategic Planning', 'text' => 'We develop execution roadmaps, procurement plans and risk mitigation strategies.'],
        ['title' => 'Execution & Integration', 'text' => 'Industry specialists deploy the plan under strict quality and safety standards.'],
        ['title' => 'Continuous Support', 'text' => 'Long-term maintenance, operational optimization and technical assistance.'],
    ];
}
