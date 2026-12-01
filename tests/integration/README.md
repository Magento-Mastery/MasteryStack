# MasteryStack Integration Tests

Isolated integration suite. Uses dedicated compose project name, random host ports, test `.env`, and test DB names. It does **not** modify existing user projects in `data/` except creating temporary `ms-*` test folders if you run app scaffolds.

## Run

```bash
./tests/integration/run.sh smoke php mysql redis mailpit node nginx xdebug
```

Full suite (includes app scaffolds placeholders):
```bash
./tests/integration/run.sh
```

Keep stack running for debugging:
```bash
KEEP_STACK=1 ./tests/integration/run.sh smoke php mysql
```

Reports are written to `tests/integration/reports/report-*.md` and `.json`.

## Real app tests

Full Magento/Laravel/Symfony/WordPress installs are heavy and require network access/composer credentials (Magento repo keys). The suite includes smoke/app-routing checks and explicit SKIP/NOT-EXECUTED markers for full installs unless credentials/artifacts are provided.

Magento compatibility must be checked against the exact Magento release tested (PHP/MySQL/search matrix) before claiming pass.
