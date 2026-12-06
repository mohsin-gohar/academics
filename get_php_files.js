const fs = require('fs');
const path = require('path');

const dir = '/f/Xampp/htdocs/student-task-manager';

// Use git to find tracked files
try {
  const { execSync } = require('child_process');
  const output = execSync('git ls-files -- "*.php"', { cwd: dir });
  const files = output.toString().split('\n').filter(f => f.trim());
  fs.writeFileSync('/tmp/php_tracked.txt', files.join('\n'));
  console.log('Found ' + files.length + ' tracked PHP files');
  files.forEach(f => console.log(f));
} catch(e) {
  console.error('Error:', e.message);
}