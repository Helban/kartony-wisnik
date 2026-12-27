import { execFileSync } from 'node:child_process';

const SHOPS = ['kartony-wisnik', 'cherrybarrow-boxes'];

/** Every run comes from one address and would hit the hourly limits of a demo shop after a few rounds. */
export default () => {
  const running = execFileSync('docker', ['compose', 'ls', '--quiet'], { encoding: 'utf8' }).split('\n');
  SHOPS.filter((shop) => running.includes(shop)).forEach((shop) => execFileSync('docker', [
    'compose', '-p', shop, 'exec', '-T', 'db', 'mariadb', '-uroot', '-plocal-only', 'prestashop', '-e', 'DELETE FROM ps_demoguard_counter',
  ]));
};
