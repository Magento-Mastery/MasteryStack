# Release checklist

- [ ] No secrets in git history or working tree (`.env`, passwords, tokens, private keys)
- [ ] `.env.example` contains only safe defaults
- [ ] `docker compose ... config` validates core/search/optional profiles
- [ ] README links resolve
- [ ] Screenshots replaced
- [ ] CHANGELOG updated
- [ ] License/org/branding correct
- [ ] Repository icon and social preview match `brand/`
- [ ] ShellCheck and Compose validation pass
- [ ] PHP 8.2-8.5 and search images build
- [ ] CI green on GitHub Actions
- [ ] Portainer/socket security note reviewed
