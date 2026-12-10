// Disposable localhost SMTP fixture. Never distributes or forwards mail.
const net = require('net');
const fs = require('fs');
net.createServer(socket => {
    let buffer = '', mode = '', body = '', recipients = [];
    const reply = line => socket.write(line + '\r\n');
    reply('220 localhost Frame Crafts test sink');
    socket.on('data', bytes => {
        buffer += bytes.toString();
        let split;
        while ((split = buffer.indexOf('\r\n')) !== -1) {
            const line = buffer.slice(0, split); buffer = buffer.slice(split + 2);
            if (mode === 'data') {
                if (line === '.') {
                    fs.appendFileSync('.test-env/smtp-messages.jsonl', JSON.stringify({recipients, body}) + '\n');
                    body = ''; mode = ''; reply('250 Message accepted locally');
                } else body += line + '\n';
                continue;
            }
            if (mode === 'username') { mode = 'password'; reply('334 UGFzc3dvcmQ6'); continue; }
            if (mode === 'password') { mode = ''; reply('235 Authentication successful'); continue; }
            if (/^EHLO|^HELO/i.test(line)) socket.write('250-localhost\r\n250-AUTH LOGIN\r\n250 SIZE 1048576\r\n');
            else if (/^AUTH LOGIN/i.test(line)) { mode = 'username'; reply('334 VXNlcm5hbWU6'); }
            else if (/^MAIL FROM:/i.test(line)) { recipients = []; reply('250 Sender OK'); }
            else if (/^RCPT TO:/i.test(line)) {
                if (line.includes('reject@example.test')) reply('550 Rejected for local failure test');
                else { recipients.push(line); reply('250 Recipient OK'); }
            } else if (/^DATA$/i.test(line)) { mode = 'data'; reply('354 End with a dot'); }
            else if (/^QUIT$/i.test(line)) { reply('221 Bye'); socket.end(); }
            else reply('250 OK');
        }
    });
    socket.on('error', () => {});
}).listen(2526, '127.0.0.1', () => console.log('Local test SMTP sink ready on 127.0.0.1:2526'));
