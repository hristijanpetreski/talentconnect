# Demo accounts

`php artisan migrate:fresh --seed` drops the database and rebuilds this demo. Every account is email-verified. The password for every account is `password`.

| Name | Email | Password | Role | Company | Preferred category |
|---|---|---|---|---|---|
| Elena Kostova | elena@talentconnect.test | password | Employer | Horizon Labs | |
| Marko Nikolov | marko@talentconnect.test | password | Employer | Vardar Studio | |
| Ivana Trajkovska | ivana@talentconnect.test | password | Candidate | | IT |
| Petar Dimitrov | petar@talentconnect.test | password | Candidate | | Marketing |
| Sara Ilieska | sara@talentconnect.test | password | Candidate | | Design |

Each candidate has a phone (`+389 70 100 001`, `+389 70 100 002`, and `+389 70 100 003`) and a current CV copied from `database/seeders/files/sample-cv.pdf` onto the private disk. Each application stores its own copy of that file.

## Elena Kostova (Horizon Labs)

Ten jobs:

- Open: Backend Developer, Frontend Developer, DevOps Engineer, Marketing Coordinator, Accountant, Product Designer, Sales Associate, Office Coordinator
- Closed: Data Analyst
- Archived: Content Writer

## Marko Nikolov (Vardar Studio)

Five jobs:

- Open: Brand Designer, Junior Developer, Finance Assistant, Account Executive
- Closed: UX Designer

## Ivana Trajkovska

Three applications:

- Backend Developer at Horizon Labs — new (includes a cover letter)
- Marketing Coordinator at Horizon Labs — reviewed
- Data Analyst at Horizon Labs — shortlisted (the job is closed)

## Petar Dimitrov

Two applications:

- Product Designer at Horizon Labs — rejected
- Brand Designer at Vardar Studio — withdrawn (status stays new)

## Sara Ilieska

One application:

- Accountant at Horizon Labs — new
