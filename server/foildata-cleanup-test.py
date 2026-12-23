"""Run as wp-foildata in the deployed map directory, with the test ID as argv[1]."""

import fcntl
import json
import re
import sys


def prepare(file, field, spot_id):
    fcntl.flock(file, fcntl.LOCK_EX)
    original = file.read()
    records = json.loads(original)
    matches = [row for row in records if row.get(field) == spot_id]
    if len(matches) != 1:
        raise ValueError(f"Expected one test record in {file.name}, found {len(matches)}")
    remaining = [row for row in records if row.get(field) != spot_id]
    return matches[0], (file, original, remaining)


def save(file, original, remaining):
    encoded = json.dumps(remaining, ensure_ascii=False, indent=2).encode("utf-8")
    file.seek(0)
    if file.read() != original:
        raise RuntimeError(f"{file.name} changed during cleanup")
    file.seek(0)
    file.write(encoded)
    file.truncate()
    file.seek(0)
    if json.load(file) != remaining:
        raise RuntimeError(f"Verification failed for {file.name}")


def cleanup(spot_id):
    match = re.fullmatch(r"phantom-test-spot-([0-9]+)(?:-[0-9]+)?", spot_id)
    if not match:
        raise ValueError("Unexpected test spot ID")

    # Validate both records before changing either file. Keep ownership and ACLs.
    with open("spots.json", "r+b") as spots, open("infos.json", "r+b") as infos:
        spot, spot_update = prepare(spots, "id", spot_id)
        info, info_update = prepare(infos, "spotId", spot_id)
        if (spot.get("kind") != "test-spot"
                or spot.get("name") != f"Phantom Test Spot {match[1]}"
                or info.get("userName") != "foildata tester"):
            raise ValueError("Refusing to remove a non-test record")
        save(*spot_update)
        save(*info_update)
    print(f"Verified removal of {spot_id} and its info record")


if __name__ == "__main__":
    cleanup(sys.argv[1])
