# JobPilot user manual

JobPilot looks for jobs that match your profile, scores them, and emails you a draft letter. It does not apply until you press Approve.

![Dashboard after login](images/dashboard.png)

## 1. What it does, and what it will never do

Each day it searches public job APIs and RSS feeds. It keeps jobs that look recent and relevant, asks an AI model for a score and a cover letter, and emails you when the score is high enough.

It will never:

- submit a LinkedIn, Indeed, or other web form
- email an employer while Dry-run is on
- apply because an email program opened a link

You either press Approve, or you submit the form yourself and then press Mark as applied.

## 2. First login and the password

Open the site address. Sign in with the email and password that were put in the server settings.

![Login page](images/login.png)

Go to Profile, section Password. Type the current password, then a new one twice. Use at least 8 characters. Save.

## 3. Profile, skills, titles, and locations

Open Profile.

- Name, headline, city, and years of experience are what the letter is allowed to claim.
- Put one skill per line.
- Put one target title per line.
- Put one target location per line.

The seeded profile is Abdul Rehman, AI Developer, Lahore, with the skills and titles already filled in. Edit anything that is out of date, then Save profile.

![Profile editor](images/profile.png)

Projects use one block per project, with a blank line between blocks:

```text
AI customer support agent | FastAPI, LangChain, Groq | Answers questions from a knowledge base.
```

The model may mention only projects and skills that are on this page.

## 4. Upload your CV

On the same page, choose a PDF no larger than 2 MB and press Upload CV. The file is stored outside the public website folder. You can download it again from this page to check it.

JobPilot attaches this PDF only when it emails an employer.

## 5. Job sources and API keys

Open Settings to turn sources on or off. The keys themselves are typed into the server `.env` file by whoever deploys the site, not into the web form.

### JSearch (RapidAPI)

1. Create a free account at https://rapidapi.com/auth/sign-up
2. Open https://rapidapi.com/letscrape-6bRBa3QguO5/api/jsearch
3. Subscribe to the free plan.
4. Copy the `X-RapidAPI-Key` into `JSEARCH_API_KEY`.

Indeed and LinkedIn in Settings use this same key. They keep only listings published on those sites. Approving one still does not fill in the site's form.

### Gemini

1. Open https://aistudio.google.com/apikey
2. Create an API key.
3. Put it in `GEMINI_API_KEY`.
4. Leave `AI_PROVIDER=gemini`. The model is `gemini-2.5-flash`.

### Groq, used if Gemini fails

1. Open https://console.groq.com/keys
2. Create a key.
3. Put it in `GROQ_API_KEY`.
4. Set `AI_PROVIDER=groq` only if you want Groq to go first.

### Adzuna, optional

1. Open https://developer.adzuna.com/signup
2. Create an application and copy the app id and app key.
3. Set `ADZUNA_APP_ID`, `ADZUNA_APP_KEY`, and `ADZUNA_COUNTRIES=ae,sa`.

Remotive, Remote OK, and We Work Remotely do not need a key.

After a key changes, the person who manages the server runs `php artisan config:cache`.

## 6. Match scores

The score is 0 to 100:

- 50% skills
- 20% title and seniority
- 15% location and work type
- 15% company and salary signals

A job is emailed to you only when it fits and the score is at least your minimum (70 unless you change it). These are rejected even with a high score: unpaid or commission-only work, remote roles limited to the US or EU, mandatory Arabic, 6 or more years required, non-technical roles, and postings that ask for money.

![A scored job](images/job.png)

## 7. The daily email

The email shows the title, company, location, score, why it fits, matched skills, missing skills, the job link, and the draft letter. Approve and Decline open a confirmation page. Press the button on that page. Opening the email is not a decision.

No answer within 48 hours is treated as a decline.

The same jobs are under Pending in the website. You can edit the letter before you approve.

![Approval email](images/email.png)

## 8. Email applications and manual applications

If the posting includes an application email, Approve sends your letter and CV to that address.

If the posting is a web form, JobPilot emails you "Ready to submit" with the letter and the link, and the job becomes Manual submit. You apply on that site yourself, then press Mark as applied.

## 9. Dry-run, then going live

Dry-run is on when you first install. Approve still records your decision, but no email is sent to an employer.

When a letter looks right and the CV is uploaded:

1. Settings → clear Dry-run → Save.
2. Open a held job and press Send application.

New approvals after that are sent for real.

## 10. Logs and the digest

Run logs shows when a search started, how many jobs were new, and which source failed. A failed source does not cancel the others.

Once a day you also get a short digest: found, evaluated, waiting, applied, and failed sources. A separate email arrives if a run crashes.

## 11. Run time and minimum score

Settings → Daily run time and Timezone. The default is 08:00 in Asia/Karachi. Minimum score is on the same page. Save.

Run now processes one small batch immediately. The every-minute task continues the rest, so a slow host does not have to finish everything in one click.

## 12. FAQ

**The dashboard is empty.** Check Run logs. A missing API key is listed there. Remotive, Remote OK, and We Work Remotely still run without a key.

**I never got the approval email.** Use `php artisan jobpilot:test-mail` or ask the person who set up mail. The job is still under Pending.

**I clicked Approve and nothing was emailed.** Dry-run is probably still on. Turn it off, then press Send application.

**The approval link says it is invalid.** It expired after 48 hours, or it was already used.

**Can it apply on LinkedIn for me?** No.

## 13. Privacy

JobPilot stores your account, profile, CV, the jobs it has seen, scores, letters, approval decisions, and a short record of each AI call (provider, token counts, and an estimated cost). It does not store the API keys in the database; those stay in `.env`.

To delete the data, remove your CV from the server file `storage/app/private/cvs`, then drop the database or delete the rows in `profiles`, `job_listings`, `job_scores`, `approvals`, `applications`, `ai_calls`, and `run_logs`. Deleting the admin user removes the profile linked to it.
