# JobPilot — short guide

Print this from the browser (A4). Screenshots live in the full manual.

## What it does

JobPilot finds matching jobs, scores them, and emails you a draft letter. It applies only after you press Approve. It never fills in LinkedIn, Indeed, or any other form.

## First day

1. Log in. Change the password under Profile.
2. Check your name, skills, titles, locations, and projects. Save.
3. Upload a PDF CV, 2 MB or smaller.
4. Leave Dry-run on until a letter looks right.

## Keys the site needs

Someone with access to the server `.env` file adds:

- Gemini: https://aistudio.google.com/apikey
- Groq fallback: https://console.groq.com/keys
- JSearch: https://rapidapi.com/letscrape-6bRBa3QguO5/api/jsearch
- Adzuna (optional): https://developer.adzuna.com/signup

## Scores

70 or higher, and no deal-breaker, means you get an email. Deal-breakers: unpaid work, US/EU-only remote, mandatory Arabic, 6+ years, non-technical roles, or a fee to apply.

## Each morning

Read the email. Approve or Decline opens a page; press the button there. Edit the letter on the job page first if you want. Silence for 48 hours declines the job.

Email jobs are sent with your CV. Form jobs are left for you, then you press Mark as applied.

## Go live

Settings → turn Dry-run off → Save. On older practice jobs, press Send application.

## If something looks wrong

Run logs names the source that failed. Pending still lists jobs when mail is late. Test mail with `php artisan jobpilot:test-mail`.

## Your data

The site stores your profile, CV, jobs, letters, and decisions. API keys stay in `.env`. Delete the CV file and the database rows to remove them.
