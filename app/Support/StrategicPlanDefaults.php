<?php

namespace App\Support;

/**
 * The 2027–2030 Strategic Plan pillars as written in the plan document.
 * Seeded into strategic_pillars, and shown on the public site until an admin has added any.
 */
class StrategicPlanDefaults
{
    public static function pillars(): array
    {
        return [
            [
                'number' => 1,
                'slug' => 'public-policy-influencing',
                'title' => 'Public Policy Influencing',
                'objective' => 'Enabling policy and business environment',
                'tagline' => 'Advocating for predictable, private sector-friendly policies that reduce the cost of doing business.',
                'hero_image' => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1800&q=80',
                'summary' => 'Responsive policy frameworks and an enabling business environment are critical to the success of this plan. Top of the Chamber\'s lobby agenda is the need for predictable private sector and MSME-friendly policies that reduce the current high cost of doing business and ensure broad-based wealth creation that spills over to the vulnerable in society.',
                'outcomes' => [
                    'Predictable, private sector and MSME-friendly policies.',
                    'A reduced cost of doing business in Livingstone and Zambia.',
                    'Evidence-based research that strengthens the Chamber\'s lobby for a conducive policy environment.',
                ],
                'focus_areas' => [
                    ['title' => 'Strategic lobby & advocacy partnerships', 'description' => 'Engage public and private sector stakeholders to secure responsive policy frameworks and an enabling business environment.'],
                    ['title' => 'Policy & business research capacity', 'description' => 'Improve the Chamber\'s in-house policy and business development research to produce evidence-based results.'],
                    ['title' => 'Local-level advocacy skills', 'description' => 'Improve local-level lobby and advocacy skills among members.'],
                    ['title' => 'Public-Private Dialogue', 'description' => 'Strengthen PPD and liaison with senior levels of government and state agencies through the policy and advocacy unit.'],
                ],
                'kpis' => [
                    ['label' => 'Policy submissions / position papers', 'target' => 'Set in annual work plan'],
                    ['label' => 'Public-Private Dialogue engagements', 'target' => 'Set in annual work plan'],
                    ['label' => 'Research briefs published', 'target' => 'Set in annual work plan'],
                ],
                'sort' => 10,
            ],
            [
                'number' => 2,
                'slug' => 'msme-competitiveness',
                'title' => 'MSME Competitiveness',
                'objective' => 'Increased value-adding services and enhanced delivery',
                'tagline' => 'Designing innovative business support services that are as quick and creative as the businesses they serve.',
                'hero_image' => 'https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=1800&q=80',
                'summary' => 'Designing and providing value-adding services, and changing how efficiently business support is delivered, will be the hallmark of this plan. The Chamber will design new business support services and improved delivery processes that make businesses more competitive.',
                'outcomes' => [
                    'Increased value-adding services for the business community.',
                    'Improved service delivery for enhanced profitability and competitiveness.',
                    'Greater member resilience and retention.',
                ],
                'focus_areas' => [
                    ['title' => 'Tailored financial products', 'description' => 'Fairly priced, tailor-made MSME and industry-specific financial products.'],
                    ['title' => 'Brand development & promotion', 'description' => 'Bringing about brand-led businesses among MSMEs.'],
                    ['title' => 'Business incubation', 'description' => 'Physical and virtual incubation services for MSMEs.'],
                    ['title' => 'Market linkages', 'description' => 'Market linkage and market facilitation services.'],
                    ['title' => 'Capacity building & mentorship', 'description' => 'Entrepreneurial capacity building and mentorships.'],
                    ['title' => 'MSME clusters', 'description' => 'Clusters for pooled services and economies of scale and scope.'],
                    ['title' => 'One-stop shop', 'description' => 'A facility where MSMEs access services from partner business-facilitation agencies.'],
                    ['title' => 'ICT for business', 'description' => 'Promote e-payments, e-learning, e-procurement and internet use to reduce the cost of doing business.'],
                    ['title' => 'In-house staff capacity', 'description' => 'Upgrade staff skills and add key dedicated expertise.'],
                ],
                'kpis' => [
                    ['label' => 'New business development services launched', 'target' => 'Set in annual work plan'],
                    ['label' => 'MSMEs reached through BDS & training', 'target' => 'Set in annual work plan'],
                    ['label' => 'Member retention rate', 'target' => 'Set in annual work plan'],
                ],
                'sort' => 20,
            ],
            [
                'number' => 3,
                'slug' => 'partnership-for-sustainable-development',
                'title' => 'Partnership for Sustainable Development',
                'objective' => 'Established strategic business partnerships',
                'tagline' => 'Strategic alliances that drive investment and access to services and markets.',
                'hero_image' => 'https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=1800&q=80',
                'summary' => 'Fostering and nurturing strategic business partnerships and alliances cuts across every area of this plan. It will be achieved by establishing business exposure and networking platforms for each business cluster, and by promoting joint investment ventures among MSMEs and with large corporate companies.',
                'outcomes' => [
                    'Increased investment and access to services and markets.',
                    'Joint ventures between MSMEs and large corporates in earmarked industries.',
                    'Easier member access to financial, capacity-building and regulatory institutions.',
                ],
                'focus_areas' => [
                    ['title' => 'Exposure & networking platforms', 'description' => 'A home for every business cluster to share ideas and best practices and build fellowship.'],
                    ['title' => 'Joint investment ventures', 'description' => 'In tourism, renewable energy, manufacturing, agriculture, forestry, environmental conservation, creative arts and infrastructure.'],
                    ['title' => 'Institutional alliances', 'description' => 'Partnerships with financial, capacity-building and business regulatory institutions.'],
                    ['title' => 'Public sector & development partners', 'description' => 'Partnerships with local authorities, central government, corporates and development agencies.'],
                ],
                'kpis' => [
                    ['label' => 'Active partnership agreements (MoUs)', 'target' => 'Set in annual work plan'],
                    ['label' => 'Cluster networking platforms established', 'target' => 'Set in annual work plan'],
                    ['label' => 'Joint ventures facilitated', 'target' => 'Set in annual work plan'],
                ],
                'sort' => 30,
            ],
            [
                'number' => 4,
                'slug' => 'institutional-strengthening',
                'title' => 'Institutional Strengthening',
                'objective' => 'Improved organisational structures and management capacity',
                'tagline' => 'Professional governance and management for effective service delivery and accountability.',
                'hero_image' => 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=1800&q=80',
                'summary' => 'Improved organisational structures and management capacity are key drivers of the new business model. The Chamber will reconfigure its organisational and management structure to optimise service delivery and its management and technical capabilities.',
                'outcomes' => [
                    'Sound organisational structures and improved corporate governance.',
                    'The right skills and the right people in the right staff positions.',
                    'Enhanced transparency and accountability.',
                ],
                'focus_areas' => [
                    ['title' => 'Revival of affiliates & members', 'description' => 'Facilitate democratic elections that bring in visionary leaders committed to the new business model.'],
                    ['title' => 'Governance structures', 'description' => 'Strict adherence to governance ethics, administrative procedures, plans and results.'],
                    ['title' => 'Official business premises', 'description' => 'Help affiliates and members secure premises for access, visibility and local policy influence.'],
                    ['title' => 'Staff establishment', 'description' => 'Move towards the proposed structure: CEO with Administration, Finance, BDS, Membership, Programmes, Marketing & Publicity and Research functions.'],
                    ['title' => 'Member expertise', 'description' => 'Use the business development skills that already exist among members for the benefit of other non-competing businesses.'],
                    ['title' => 'Systems & policies', 'description' => 'A financial system policy and accounting manual, a management information system (dashboard), a website and member communication.'],
                ],
                'kpis' => [
                    ['label' => 'Board meetings held (minimum 6 per year)', 'target' => '6 / year'],
                    ['label' => 'Key staff positions filled', 'target' => 'Set in annual work plan'],
                    ['label' => 'Policies & manuals adopted', 'target' => 'Set in annual work plan'],
                ],
                'sort' => 40,
            ],
            [
                'number' => null,
                'slug' => 'financial-sustainability',
                'title' => 'Enhanced Financial Sustainability',
                'objective' => '45% of the annual budget from own income by 2030',
                'tagline' => 'A cross-cutting objective: moving from project dependence to a self-sustaining Chamber.',
                'hero_image' => 'https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=1800&q=80',
                'summary' => 'A key driver of the strategic and business model shift is the need for the Chamber to invest innovatively in business ventures that improve its income and build its asset base. The aim is to raise the Chamber\'s sustainability index to about 45% of its annual budget by 2030.',
                'outcomes' => [
                    '45% of the annual budget generated through own services and investments by 2030.',
                    'A diversified income base and a growing asset base.',
                    'Selected investment initiatives promoted among affiliates and members.',
                ],
                'focus_areas' => [
                    ['title' => 'Adjusted membership fees', 'description' => 'Revised fees, set by margins that keep membership within reach of the majority of members.'],
                    ['title' => 'Cost recovery & service charges', 'description' => 'Design and promotion of cost-sharing, cost-recovery and commission/service charges.'],
                    ['title' => 'Membership growth', 'description' => 'Membership campaigns, recruitment of corporates, and member retention.'],
                    ['title' => 'Fundraising & sponsorship', 'description' => 'Fundraising, member sponsorship and donor-funded projects.'],
                ],
                'kpis' => [
                    ['label' => 'Share of annual budget from own income', 'target' => '45% by 2030'],
                    ['label' => 'Paid-up members in good standing', 'target' => 'Set in annual work plan'],
                    ['label' => 'Non-subscription income streams', 'target' => 'Set in annual work plan'],
                ],
                'is_cross_cutting' => true,
                'sort' => 50,
            ],
        ];
    }
}
