# Foildata

The website [project7III.com/foildata](https://project7iii.com/foildata) in all
its glory.

## iOS API key

The key used by `map/submit-spot-ios.php` is server-only. Production reads it
from `/etc/foildata/api-key`; the directory is `root:wp-foildata` mode 0750 and
the file is mode 0640. Never add the key or a `map/.api-key` file to this
repository or the deployment payload.

The generator's authenticated post-deploy check needs a local credential.
Set `FOILDATA_API_KEY` or store the key in `~/.config/foildata/api-key` with
mode 0600. The generator checks that it can load the key before it enables
maintenance mode. Keep it out of `static/` and `public/`. The generator copies
map assets recursively, including hidden files.

Choose **3. Production build only** to run the SEO and deployment file checks
without uploading anything or requiring the local key.

Both `public/map/submit-spot-ios.php` and its source copy at
`static/map/files/submit-spot-ios.php` must keep the absolute production path.
This prevents a normal site deployment from reverting to a secret inside the
document root. After deployment, confirm the endpoint still contains that path
and that `https://project7iii.com/foildata/map/.api-key` returns HTTP 403.

The generator installs the versioned `server/image-upload.php` outside the web
root and runs `server/foildata-post-deploy` after rsync. The latter restores the
isolated `wp-foildata` ownership only on community JSON and upload directories;
PHP application code remains root-owned and read-only. Do not restore the old
recursive `www-data:www-data` ownership step.

The generator project is `/Users/simxn/Documents/Xcode/Foil Data Site Generator`
and must be run with this repository as its working directory. Production
deployment now validates the secure endpoint and helper references before any
upload and performs the authenticated write/cleanup check before maintenance
mode is cleared.

For cleanup, the generator streams `server/foildata-cleanup-test.py` over SSH
to `sudo -n -u wp-foildata -- python3` in the deployed map directory. The
helper verifies the test spot and its info before removing them, then checks
both JSON files. Keep the helper outside `public/` and preserve the existing
JSON ownership and permissions.
