<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed two demo freelancers with realistic clients, projects, and invoices.
     */
    public function run(): void
    {
        $this->seedFirstFreelancer();
        $this->seedSecondFreelancer();
    }

    /**
     * Seed the primary demo freelancer with 12 clients, 6 projects, and 8 invoices.
     */
    private function seedFirstFreelancer(): void
    {
        $omar = User::factory()->create([
            'name' => 'Omar Elkaleh',
            'email' => 'omar@example.com',
            'email_verified_at' => now(),
            'password' => 'password',
        ]);

        $alMadar = Client::factory()->for($omar)->create([
            'name' => 'Al-Madar Digital',
            'email' => 'billing@almadar-digital.ly',
            'phone' => '+218 91 210 4410',
            'company' => 'Al-Madar Digital',
        ]);

        $noorStudio = Client::factory()->for($omar)->create([
            'name' => 'Noor Architecture Studio',
            'email' => 'contact_ly@noorstudio.ly',
            'phone' => '+218 92 340 8821',
            'company' => 'Noor Architecture',
        ]);

        Client::factory()->for($omar)->create([
            'name' => 'Tariq Al-Mansouri',
            'email' => null,
            'phone' => '+218 91 554 1190',
            'company' => null,
        ]);

        $benghaziRoasters = Client::factory()->for($omar)->create([
            'name' => 'Benghazi Coffee Roasters',
            'email' => 'orders@benghaziroasters.ly',
            'phone' => '+218 94 712 3305',
            'company' => 'Benghazi Roasters LLC',
        ]);

        Client::factory()->for($omar)->create([
            'name' => 'Huda El-Sharif',
            'email' => 'huda.sharif@example.com',
            'phone' => null,
            'company' => 'Sharif Dental Clinic',
        ]);

        $cyrenaicaLogistics = Client::factory()->for($omar)->create([
            'name' => 'Cyrenaica Logistics',
            'email' => 'finance@cyrenaica-log.ly',
            'phone' => '+218 91 889 2044',
            'company' => 'Cyrenaica Logistics',
        ]);

        Client::factory()->for($omar)->create([
            'name' => 'Youssef Kaled',
            'email' => null,
            'phone' => '+218 92 601 7743',
            'company' => 'Kaled Auto Parts',
        ]);

        $medinaTech = Client::factory()->for($omar)->create([
            'name' => 'Medina Tech Hub',
            'email' => 'hello@medinatech.ly',
            'phone' => '+218 91 332 9087',
            'company' => 'Medina Tech Hub',
        ]);

        Client::factory()->for($omar)->create([
            'name' => 'Amina Ben-Saud',
            'email' => 'amina@bensaud-design.ly',
            'phone' => '+218 92 418 5520',
            'company' => null,
        ]);

        $tripoliFresh = Client::factory()->for($omar)->create([
            'name' => 'Tripoli Fresh Market',
            'email' => 'accounts@tripolifresh.ly',
            'phone' => '+218 91 776 3129',
            'company' => 'Tripoli Fresh Group',
        ]);

        Client::factory()->for($omar)->create([
            'name' => 'Faisal Al-Zawi',
            'email' => 'faisal.zawi@example.com',
            'phone' => '+218 94 220 6618',
            'company' => 'Al-Zawi Contracting',
        ]);

        Client::factory()->for($omar)->create([
            'name' => 'Lina Mansour',
            'email' => 'lina_design@example.com',
            'phone' => null,
            'company' => null,
        ]);

        $websiteRedesign = Project::factory()->active()->for($alMadar)->create([
            'title' => 'Corporate Website Redesign',
            'description' => 'Responsive marketing site and service catalog in Arabic and English.',
        ]);

        $portfolioSite = Project::factory()->active()->for($noorStudio)->create([
            'title' => 'Portfolio & Case Studies Site',
            'description' => 'Visual project showcase with filterable architecture case studies.',
        ]);

        $coffeeStore = Project::factory()->active()->for($benghaziRoasters)->create([
            'title' => 'Online Bean Subscription Store',
            'description' => 'Recurring coffee ordering flow with local delivery scheduling.',
        ]);

        $trackingPortal = Project::factory()->completed()->for($cyrenaicaLogistics)->create([
            'title' => 'Shipment Tracking Portal',
            'description' => 'Customer-facing freight lookup and delivery status dashboard.',
        ]);

        $eventLanding = Project::factory()->completed()->for($medinaTech)->create([
            'title' => 'Event Registration Landing Page',
            'description' => 'Annual tech meetup landing page with speaker schedule and signup form.',
        ]);

        $catalogApp = Project::factory()->active()->for($tripoliFresh)->create([
            'title' => 'Weekly Catalog Mobile Web App',
            'description' => 'Mobile-first grocery catalog updated weekly by store managers.',
        ]);

        Invoice::factory()->overdue()->for($websiteRedesign)->create([
            'purpose' => 'First payment',
            'amount' => '1250.500',
            'due_date' => now()->subDays(14)->toDateString(),
        ]);

        Invoice::factory()->overdue()->for($portfolioSite)->create([
            'amount' => '850.250',
            'due_date' => now()->subDays(5)->toDateString(),
        ]);

        Invoice::factory()->pending()->for($websiteRedesign)->create([
            'purpose' => 'Final milestone',
            'amount' => '1500.000',
            'due_date' => now()->subDays(10)->toDateString(),
        ]);

        Invoice::factory()->pending()->for($coffeeStore)->create([
            'purpose' => 'Storefront setup deposit',
            'amount' => '2400.000',
            'due_date' => now()->addDays(15)->toDateString(),
        ]);

        Invoice::factory()->paid()->for($trackingPortal)->create([
            'purpose' => 'Full project delivery',
            'amount' => '4800.000',
            'due_date' => now()->subDays(30)->toDateString(),
        ]);

        Invoice::factory()->paid()->for($eventLanding)->create([
            'amount' => '750.250',
            'due_date' => now()->subDays(20)->toDateString(),
        ]);

        $oldDraftTimestamp = now()->subDays(60);

        Invoice::factory()->draft()->for($catalogApp)->create([
            'amount' => '620.000',
            'due_date' => now()->addDays(20)->toDateString(),
            'created_at' => $oldDraftTimestamp,
            'updated_at' => $oldDraftTimestamp,
        ]);

        $recentDraftTimestamp = now()->subDays(2);

        Invoice::factory()->draft()->for($coffeeStore)->create([
            'amount' => '320.750',
            'due_date' => now()->addDays(25)->toDateString(),
            'created_at' => $recentDraftTimestamp,
            'updated_at' => $recentDraftTimestamp,
        ]);
    }

    /**
     * Seed the secondary demo freelancer with 5 clients, 3 projects, and 6 invoices.
     */
    private function seedSecondFreelancer(): void
    {
        $sara = User::factory()->create([
            'name' => 'Sara Benali',
            'email' => 'sara@example.com',
            'email_verified_at' => now(),
            'password' => 'password',
        ]);

        $sabrathaTravel = Client::factory()->for($sara)->create([
            'name' => 'Sabratha Travel Agency',
            'email' => 'desk@sabrathatravel.ly',
            'phone' => '+218 91 612 4401',
            'company' => 'Sabratha Travel',
        ]);

        Client::factory()->for($sara)->create([
            'name' => 'Karim El-Faitouri',
            'email' => null,
            'phone' => '+218 92 733 1902',
            'company' => null,
        ]);

        $oasisHealth = Client::factory()->for($sara)->create([
            'name' => 'Oasis Health Clinic',
            'email' => 'info@oasishealth.ly',
            'phone' => '+218 94 509 8812',
            'company' => 'Oasis Medical Group',
        ]);

        $monaFitouri = Client::factory()->for($sara)->create([
            'name' => 'Mona Al-Fitouri',
            'email' => 'mona_fitouri@example.com',
            'phone' => null,
            'company' => 'Fitouri Interiors',
        ]);

        Client::factory()->for($sara)->create([
            'name' => 'Ziad Al-Obaidi',
            'email' => null,
            'phone' => '+218 91 904 3371',
            'company' => 'Obaidi Bakery',
        ]);

        $bookingPlatform = Project::factory()->active()->for($sabrathaTravel)->create([
            'title' => 'Tour Booking Platform',
            'description' => 'Package inquiry and itinerary management portal for domestic tours.',
        ]);

        $clinicWebsite = Project::factory()->completed()->for($oasisHealth)->create([
            'title' => 'Patient Appointment Website',
            'description' => 'Clinic directory, doctor profiles, and appointment request forms.',
        ]);

        $interiorLookbook = Project::factory()->active()->for($monaFitouri)->create([
            'title' => 'Interior Design Lookbook',
            'description' => 'Editorial gallery and consultation request page.',
        ]);

        Invoice::factory()->overdue()->for($bookingPlatform)->create([
            'purpose' => 'Booking engine milestone',
            'amount' => '1800.000',
            'due_date' => now()->subDays(8)->toDateString(),
        ]);

        Invoice::factory()->pending()->for($bookingPlatform)->create([
            'purpose' => 'Final launch payment',
            'amount' => '950.500',
            'due_date' => now()->subDays(6)->toDateString(),
        ]);

        Invoice::factory()->pending()->for($interiorLookbook)->create([
            'amount' => '1100.000',
            'due_date' => now()->addDays(12)->toDateString(),
        ]);

        Invoice::factory()->paid()->for($clinicWebsite)->create([
            'amount' => '3200.750',
            'due_date' => now()->subDays(25)->toDateString(),
        ]);

        $oldDraftTimestamp = now()->subDays(45);

        Invoice::factory()->draft()->for($interiorLookbook)->create([
            'amount' => '450.000',
            'due_date' => now()->addDays(30)->toDateString(),
            'created_at' => $oldDraftTimestamp,
            'updated_at' => $oldDraftTimestamp,
        ]);

        $recentDraftTimestamp = now()->subDays(1);

        Invoice::factory()->draft()->for($clinicWebsite)->create([
            'amount' => '275.000',
            'due_date' => now()->addDays(18)->toDateString(),
            'created_at' => $recentDraftTimestamp,
            'updated_at' => $recentDraftTimestamp,
        ]);
    }
}
