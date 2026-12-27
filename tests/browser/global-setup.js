import { execFileSync } from 'node:child_process';

/** Every run comes from one address and would hit the hourly limits of the demo shop after a few rounds. */
export default () => {
  execFileSync('docker', [
    'compose', 'exec', '-T', 'db', 'mariadb', '-uroot', '-plocal-only', 'prestashop', '-e', 'DELETE FROM ps_demoguard_counter',
  ]);
};
