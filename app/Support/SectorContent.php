<?php

namespace App\Support;

/**
 * Starting text for the detail page of each business sector, written from the company profile.
 * Used once (seeder and migration); after that staff edit it in Admin → Services.
 * The company should confirm it: it describes services, and deliberately names no past projects,
 * partners, prices or timelines.
 */
final class SectorContent
{
    public const FIELDS = ['offerings', 'audiences', 'process', 'requirements', 'faqs'];

    /** @return array<string, list<mixed>> */
    public static function for(string $slug): array
    {
        return self::all()[$slug] ?? [];
    }

    /** @return array<string, array<string, list<mixed>>> */
    private static function all(): array
    {
        $item = fn (string $title, string $text) => ['title' => $title, 'text' => $text];
        $faq = fn (string $question, string $answer) => ['question' => $question, 'answer' => $answer];

        return [
            'industry-plant' => [
                'offerings' => [
                    $item('Machinery procurement', 'We help you define the specification, compare suppliers and source machinery that fits your product, capacity and budget.'),
                    $item('Installation & commissioning', 'Coordination of delivery, site preparation, installation and test runs, so equipment is handed over ready to work.'),
                    $item('Plant operations', 'Support for day-to-day running: operating procedures, staff orientation and follow-up on performance.'),
                    $item('Maintenance', 'Planned maintenance schedules, spare-part planning and fault follow-up to reduce unplanned stoppages.'),
                    $item('Automation', 'Identifying manual or slow steps and introducing controls and automation where they pay off.'),
                    $item('Workflow optimization', 'Reviewing layout and process flow to cut waste, waiting time and unnecessary handling.'),
                ],
                'audiences' => ['Manufacturers and processors', 'Government institutions and public projects', 'Investors setting up a new plant', 'Small and medium workshops', 'Agro-processing businesses', 'Cooperatives and unions', 'NGO-funded production projects'],
                'process' => [
                    $item('Site and needs assessment', 'We look at what you produce, your site, utilities and targets.'),
                    $item('Specification and sourcing', 'We agree the technical specification and compare supplier offers with you.'),
                    $item('Delivery and installation', 'We coordinate shipping, clearance, installation and testing.'),
                    $item('Operation and maintenance', 'We follow up after start-up with maintenance and improvement support.'),
                ],
                'requirements' => ['What you want to produce and the capacity you need', 'Site location, floor space and available power and water', 'Any preferred machine type, brand or standard', 'Your budget range and target start date'],
                'faqs' => [
                    $faq('Can you help if we have not chosen a machine yet?', 'Yes. Start by telling us what you want to produce and how much, and we help define the specification.'),
                    $faq('Do you support machinery we already own?', 'Send us the machine details and the problem. We will tell you what support we can offer.'),
                    $faq('How is a price set?', 'Each project is quoted after we understand the specification, site and scope.'),
                ],
            ],
            'investment-consultancy' => [
                'offerings' => [
                    $item('Market entry studies', 'An overview of demand, competition and ways to enter the market for your sector.'),
                    $item('Feasibility studies', 'Assessment of technical, financial and regulatory feasibility before you commit capital.'),
                    $item('Regulatory navigation', 'Guidance on the permits, registrations and authorities involved in your activity.'),
                    $item('Licensing support', 'Help preparing documents and following up business and investment licence applications.'),
                    $item('Joint-venture structuring', 'Advice on partnership arrangements, roles and responsibilities between local and foreign parties.'),
                    $item('Asset and site guidance', 'Support when acquiring land, premises, equipment or other assets for your project.'),
                ],
                'audiences' => ['Foreign investors and companies', 'Ethiopian investors and business owners', 'Diaspora investors', 'Companies looking for a local partner', 'Entrepreneurs starting a new venture', 'Development organisations and programmes'],
                'process' => [
                    $item('First consultation', 'We discuss your idea, goals, capital and timeline.'),
                    $item('Study and options', 'We research the market and rules and set out your options and risks.'),
                    $item('Registration and licensing', 'We help you prepare documents and follow the applications.'),
                    $item('Setup and follow-up', 'We support partner, site and equipment decisions as the business starts.'),
                ],
                'requirements' => ['The sector or activity you are interested in', 'Whether you are a local, diaspora or foreign investor', 'Your expected capital and timeline', 'Any documents or studies you already have'],
                'faqs' => [
                    $faq('Can foreigners invest in any sector?', 'Some activities are reserved for domestic investors or have conditions. We check the current rules for your activity before you commit.'),
                    $faq('Do you guarantee that a licence will be issued?', 'No. Licences are decided by government authorities. We help you prepare a complete application and follow it up.'),
                    $faq('Can we meet before deciding?', 'Yes. Send an enquiry and we will arrange a first conversation.'),
                ],
            ],
            'import-and-logistics' => [
                'offerings' => [
                    $item('Sourcing', 'Finding suitable suppliers for the goods or equipment you need and comparing their offers.'),
                    $item('Supply chain management', 'Planning orders, shipping and stock so goods arrive when you need them.'),
                    $item('Capital goods import', 'Import of machinery, equipment and vehicles for projects and businesses.'),
                    $item('Import documentation', 'Preparing and checking the commercial, shipping and permit documents an import needs.'),
                    $item('Customs clearance', 'Coordinating clearance and keeping you informed about duties and requirements.'),
                    $item('Distribution', 'Inland transport from the port or airport to your warehouse or project site.'),
                ],
                'audiences' => ['Government procurement units', 'NGOs and development projects', 'Manufacturers and construction companies', 'Importers, wholesalers and retailers', 'Small and medium enterprises', 'Institutions such as schools and health facilities'],
                'process' => [
                    $item('Requirement and quotation', 'You tell us what you need; we check sources, rules and cost.'),
                    $item('Order and documents', 'We confirm the order and prepare the import documentation.'),
                    $item('Shipping and clearance', 'We follow the shipment and coordinate customs clearance.'),
                    $item('Delivery', 'Goods are transported inland and handed over to you.'),
                ],
                'requirements' => ['Description, specification and quantity of the goods', 'Preferred country or supplier, if any', 'Delivery location and required date', 'Any duty-free privilege, permit or tender reference'],
                'faqs' => [
                    $faq('Can you import for a tender or project?', 'Send us the specification and deadline and we will tell you whether and how we can supply it.'),
                    $faq('Are duties included in the price?', 'Each quotation states what is included. Duties depend on the goods and your status.'),
                    $faq('Can you only clear goods we bought ourselves?', 'Tell us what has been shipped and we will advise what we can handle.'),
                ],
            ],
            'car-rent-and-vehicle-sales' => [
                'offerings' => [
                    $item('Short-term rental', 'Daily and weekly rental for meetings, events, airport transfers and trips.'),
                    $item('Long-term corporate rental', 'Monthly and contract rental for projects and organisations.'),
                    $item('With a professional driver', 'Experienced local drivers for city and field travel.'),
                    $item('Fleet leasing', 'Several vehicles under one agreement, with one point of contact.'),
                    $item('Scheduled maintenance', 'Servicing planned around your work for leased vehicles.'),
                    $item('Vehicle import and sales', 'Sale of imported commercial and passenger vehicles.'),
                ],
                'audiences' => ['Government institutions', 'NGOs and international organisations', 'Embassies and missions', 'Companies and construction projects', 'Tour operators and event organisers', 'Individuals and families', 'Visitors and the diaspora'],
                'process' => [
                    $item('Choose or ask', 'Pick a vehicle online or tell us what you need.'),
                    $item('Confirm', 'We confirm availability, price and documents.'),
                    $item('Handover', 'Collect the vehicle or meet your driver.'),
                    $item('Support', 'We are a call away during the rental, and handle servicing on contracts.'),
                ],
                'requirements' => ['Valid ID or passport and driving licence for self-drive', 'Dates, destinations and number of passengers', 'For organisations: company or project details', 'For purchases: vehicle type and budget'],
                'faqs' => [
                    $faq('Can I rent with a driver?', 'Yes. Add a driver when you book. Some larger vehicles always come with one.'),
                    $faq('Do I pay online?', 'No. You send a request and our team confirms it and explains how to pay.'),
                    $faq('Can we lease several vehicles?', 'Yes. Use the corporate rental form or send us an enquiry for a tailored offer.'),
                ],
            ],
        ];
    }
}
