#!/bin/sh
# Runs every automated check of this library without Symcon, credentials or
# network access. Used identically by the GitHub workflow and locally:
#   sh tests/run_all.sh
set -eu
cd "$(dirname "$0")/.."

echo '== PHP syntax'
find MySkoda tests -type f -name '*.php' -print0 | xargs -0 -n1 php -l > /dev/null

echo '== JSON files'
for file in library.json MySkoda/module.json MySkoda/form.json MySkoda/locale.json tests/public_api_contract.json; do
    python3 -m json.tool "$file" > /dev/null
done

echo '== Module structure and public API contract'
python3 tests/validate_structure.py

for test in \
    runtime_invariants \
    api_information_values \
    vehicle_refresh_regression \
    disabled_vehicle_services \
    api_1_2_contract \
    api_1_3_contract \
    charging_state_text \
    command_consistency \
    credential_plausibility
do
    echo "== $test"
    # Capture first so a failing test stops the run (sh has no pipefail).
    output=$(php -d disable_functions=curl_init,curl_exec "tests/$test.php" 2>&1) || {
        printf '%s\n' "$output"
        exit 1
    }
    printf '%s\n' "$output" | tail -n 1
done

echo 'All checks passed.'
