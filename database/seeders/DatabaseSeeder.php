<?php

namespace Database\Seeders;

use App\Enums\EmploymentType;
use App\Models\Application;
use App\Models\Cv;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Bytes of database/seeders/files/sample-cv.pdf, read once per seed.
     */
    private ?string $sampleCvContents = null;

    /**
     * Seed the demo from spec §9.
     *
     * Five verified accounts share the password "password". There are 15 jobs
     * (12 open, 2 closed, 1 archived) and 6 applications. One application is
     * rejected and a different one is withdrawn. Each candidate and each
     * application gets its own copy of the sample CV on the private disk.
     */
    public function run(): void
    {
        $employer1 = $this->employer('Elena Kostova', 'employer1@talentconnect.test', 'Horizon Labs');
        $employer2 = $this->employer('Marko Nikolov', 'employer2@talentconnect.test', 'Vardar Studio');

        $candidate1 = $this->candidate('Ivana Trajkovska', 'candidate1@talentconnect.test', '+389 70 100 001', 'IT');
        $candidate2 = $this->candidate('Petar Dimitrov', 'candidate2@talentconnect.test', '+389 70 100 002', 'Marketing');
        $candidate3 = $this->candidate('Sara Ilieska', 'candidate3@talentconnect.test', '+389 70 100 003', 'Design');

        $jobs = $this->jobs($employer1, $employer2);

        $this->application(
            $candidate1,
            $jobs['backend-developer'],
            'new',
            'I have shipped Laravel applications for three years and would like to work on Horizon Labs APIs.',
        );
        $this->application($candidate1, $jobs['marketing-coordinator'], 'reviewed');
        $this->application($candidate1, $jobs['data-analyst'], 'shortlisted');
        $this->application($candidate2, $jobs['product-designer'], 'rejected');
        $this->application($candidate2, $jobs['brand-designer'], 'withdrawn');
        $this->application($candidate3, $jobs['accountant'], 'new');
    }

    private function employer(string $name, string $email, string $company): User
    {
        return User::factory()->employer()->createOne([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'email_verified_at' => now(),
            'company_name' => $company,
        ]);
    }

    /**
     * Create a verified candidate and store their current CV.
     */
    private function candidate(string $name, string $email, string $phone, string $category): User
    {
        $candidate = User::factory()->candidate()->createOne([
            'name' => $name,
            'email' => $email,
            'password' => 'password',
            'email_verified_at' => now(),
            'phone' => $phone,
            'preferred_category' => $category,
        ]);

        Cv::factory()->for($candidate, 'candidate')->createOne([
            'path' => $this->copySampleCv('cvs'),
            'original_name' => 'sample-cv.pdf',
            'size' => strlen($this->sampleCv()),
        ]);

        return $candidate;
    }

    /**
     * Fifteen postings spread across both employers, every category, and mixed view counts.
     *
     * @return array<string, Job>
     */
    private function jobs(User $employer1, User $employer2): array
    {
        $jobs = [];

        foreach ($this->jobDefinitions($employer1, $employer2) as $key => $definition) {
            $jobs[$key] = $this->job($definition);
        }

        return $jobs;
    }

    /**
     * @return array<string, array{
     *     employer: User,
     *     title: string,
     *     description: string,
     *     location: string,
     *     category: string,
     *     employment_type: EmploymentType,
     *     salary: string|null,
     *     views: int,
     *     state: string
     * }>
     */
    private function jobDefinitions(User $employer1, User $employer2): array
    {
        return [
            'backend-developer' => [
                'employer' => $employer1,
                'title' => 'Backend Developer',
                'description' => 'Build and maintain the APIs behind Horizon Labs products.',
                'location' => 'Skopje',
                'category' => 'IT',
                'employment_type' => EmploymentType::FullTime,
                'salary' => '70.000–90.000 MKD',
                'views' => 42,
                'state' => 'open',
            ],
            'frontend-developer' => [
                'employer' => $employer1,
                'title' => 'Frontend Developer',
                'description' => 'Implement the product interface together with design.',
                'location' => 'Remote',
                'category' => 'IT',
                'employment_type' => EmploymentType::FullTime,
                'salary' => '60.000–80.000 MKD',
                'views' => 18,
                'state' => 'open',
            ],
            'devops-engineer' => [
                'employer' => $employer1,
                'title' => 'DevOps Engineer',
                'description' => 'Keep deployments, monitoring, and cloud infrastructure running.',
                'location' => 'Skopje',
                'category' => 'IT',
                'employment_type' => EmploymentType::FullTime,
                'salary' => '80.000–100.000 MKD',
                'views' => 7,
                'state' => 'open',
            ],
            'marketing-coordinator' => [
                'employer' => $employer1,
                'title' => 'Marketing Coordinator',
                'description' => 'Plan campaigns and report on how they perform.',
                'location' => 'Skopje',
                'category' => 'Marketing',
                'employment_type' => EmploymentType::FullTime,
                'salary' => '45.000–55.000 MKD',
                'views' => 11,
                'state' => 'open',
            ],
            'accountant' => [
                'employer' => $employer1,
                'title' => 'Accountant',
                'description' => 'Own the monthly close, invoices, and basic reporting.',
                'location' => 'Bitola',
                'category' => 'Finance',
                'employment_type' => EmploymentType::FullTime,
                'salary' => '50.000–65.000 MKD',
                'views' => 3,
                'state' => 'open',
            ],
            'product-designer' => [
                'employer' => $employer1,
                'title' => 'Product Designer',
                'description' => 'Design product flows and the UI kit for a six-month contract.',
                'location' => 'Remote',
                'category' => 'Design',
                'employment_type' => EmploymentType::Contract,
                'salary' => '1.500–2.000 EUR',
                'views' => 25,
                'state' => 'open',
            ],
            'sales-associate' => [
                'employer' => $employer1,
                'title' => 'Sales Associate',
                'description' => 'Talk with local customers and keep the pipeline up to date.',
                'location' => 'Ohrid',
                'category' => 'Sales',
                'employment_type' => EmploymentType::PartTime,
                'salary' => null,
                'views' => 0,
                'state' => 'open',
            ],
            'office-coordinator' => [
                'employer' => $employer1,
                'title' => 'Office Coordinator',
                'description' => 'Coordinate the office, vendors, and day-to-day admin.',
                'location' => 'Tetovo',
                'category' => 'Other',
                'employment_type' => EmploymentType::FullTime,
                'salary' => '35.000–45.000 MKD',
                'views' => 5,
                'state' => 'open',
            ],
            'data-analyst' => [
                'employer' => $employer1,
                'title' => 'Data Analyst',
                'description' => 'Turn product data into dashboards the team actually uses.',
                'location' => 'Skopje',
                'category' => 'IT',
                'employment_type' => EmploymentType::FullTime,
                'salary' => '55.000–75.000 MKD',
                'views' => 60,
                'state' => 'closed',
            ],
            'content-writer' => [
                'employer' => $employer1,
                'title' => 'Content Writer',
                'description' => 'Write articles and landing pages for the marketing site.',
                'location' => 'Remote',
                'category' => 'Marketing',
                'employment_type' => EmploymentType::PartTime,
                'salary' => null,
                'views' => 9,
                'state' => 'archived',
            ],
            'brand-designer' => [
                'employer' => $employer2,
                'title' => 'Brand Designer',
                'description' => 'Shape the visual identity for Vardar Studio clients.',
                'location' => 'Skopje',
                'category' => 'Design',
                'employment_type' => EmploymentType::FullTime,
                'salary' => '50.000–70.000 MKD',
                'views' => 14,
                'state' => 'open',
            ],
            'junior-developer' => [
                'employer' => $employer2,
                'title' => 'Junior Developer',
                'description' => 'A paid internship pairing with the product team on small features.',
                'location' => 'Bitola',
                'category' => 'IT',
                'employment_type' => EmploymentType::Internship,
                'salary' => null,
                'views' => 2,
                'state' => 'open',
            ],
            'finance-assistant' => [
                'employer' => $employer2,
                'title' => 'Finance Assistant',
                'description' => 'Support bookkeeping and client billing.',
                'location' => 'Remote',
                'category' => 'Finance',
                'employment_type' => EmploymentType::FullTime,
                'salary' => '40.000–50.000 MKD',
                'views' => 8,
                'state' => 'open',
            ],
            'account-executive' => [
                'employer' => $employer2,
                'title' => 'Account Executive',
                'description' => 'Bring in new clients and look after existing accounts.',
                'location' => 'Skopje',
                'category' => 'Sales',
                'employment_type' => EmploymentType::FullTime,
                'salary' => '45.000–60.000 MKD',
                'views' => 1,
                'state' => 'open',
            ],
            'ux-designer' => [
                'employer' => $employer2,
                'title' => 'UX Designer',
                'description' => 'Research and prototype a client portal. This contract has ended.',
                'location' => 'Ohrid',
                'category' => 'Design',
                'employment_type' => EmploymentType::Contract,
                'salary' => '1.200–1.800 EUR',
                'views' => 33,
                'state' => 'closed',
            ],
        ];
    }

    /**
     * @param  array{
     *     employer: User,
     *     title: string,
     *     description: string,
     *     location: string,
     *     category: string,
     *     employment_type: EmploymentType,
     *     salary: string|null,
     *     views: int,
     *     state: string
     * }  $definition
     */
    private function job(array $definition): Job
    {
        $factory = Job::factory()->for($definition['employer'], 'employer');

        $factory = match ($definition['state']) {
            'open' => $factory->open(),
            'closed' => $factory->closed(),
            'archived' => $factory->archived(),
            default => throw new InvalidArgumentException("Unknown job state [{$definition['state']}]."),
        };

        return $factory->createOne([
            'title' => $definition['title'],
            'description' => $definition['description'],
            'location' => $definition['location'],
            'category' => $definition['category'],
            'employment_type' => $definition['employment_type'],
            'salary' => $definition['salary'],
            'views' => $definition['views'],
        ]);
    }

    /**
     * Store an apply-time copy of the sample CV and create the application.
     *
     * Withdrawal uses the factory state, which sets withdrawn_at and leaves status unchanged.
     */
    private function application(User $candidate, Job $job, string $state, ?string $coverLetter = null): void
    {
        $factory = Application::factory()
            ->for($job)
            ->for($candidate, 'candidate');

        $factory = match ($state) {
            'new' => $factory,
            'reviewed' => $factory->reviewed(),
            'shortlisted' => $factory->shortlisted(),
            'rejected' => $factory->rejected(),
            'withdrawn' => $factory->withdrawn(),
            default => throw new InvalidArgumentException("Unknown application state [{$state}]."),
        };

        $factory->createOne([
            'cv_path' => $this->copySampleCv('applications'),
            'cover_letter' => $coverLetter,
        ]);
    }

    /**
     * Copy the sample CV onto the private disk.
     *
     * The `local` disk is rooted at storage/app/private. Candidate files live
     * under cvs/ and apply-time copies live under applications/.
     */
    private function copySampleCv(string $directory): string
    {
        $path = $directory.'/'.Str::uuid()->toString().'.pdf';

        $stored = Storage::disk('local')->put($path, $this->sampleCv());

        if ($stored === false) {
            throw new RuntimeException("Could not store the sample CV at [{$path}].");
        }

        return $path;
    }

    private function sampleCv(): string
    {
        if ($this->sampleCvContents !== null) {
            return $this->sampleCvContents;
        }

        $contents = file_get_contents(database_path('seeders/files/sample-cv.pdf'));

        if ($contents === false) {
            throw new RuntimeException('Missing database/seeders/files/sample-cv.pdf.');
        }

        return $this->sampleCvContents = $contents;
    }
}
