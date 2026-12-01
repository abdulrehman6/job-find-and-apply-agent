# JobPilot

AI agent that finds jobs daily, scores them with an LLM, and applies only after email approval.

JobPilot never submits an application without an explicit approval. Dry-run mode is on by default.

## Status

Repository initialized. Application code lands on `develop` in subsequent phases.

## Stack

Laravel 11, PHP 8.2, MySQL, Blade, and Tailwind. Built for Hostinger shared hosting: database queue, database cache, and a single cron entry. No Docker, Redis, Supervisor, or queue daemon.

## Documentation

- [Deployment on Hostinger](docs/DEPLOYMENT_HOSTINGER.md)
- [User manual](docs/USER_MANUAL.md)
- [Deploy checklist](scripts/deploy-checklist.md)

## License

MIT. See [LICENSE](LICENSE).
