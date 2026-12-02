import { appendFileSync, mkdirSync } from 'node:fs';
import { createServer } from 'node:net';
import { dirname } from 'node:path';

/** A loopback SMTP server that accepts only the fixture's recipient. */
export async function startTestSmtp(recipient, report) {
    if (report) mkdirSync(dirname(report), { recursive: true });
    const sockets = new Set();
    const server = createServer(socket => {
        sockets.add(socket);
        socket.on('close', () => sockets.delete(socket));
        socket.on('error', () => socket.destroy());
        socket.setEncoding('utf8');
        let input = '';
        let accepted = false;
        let message = null;
        const reply = line => socket.write(`${line}\r\n`);
        reply('220 localhost Bani test mailbox');
        socket.on('data', data => {
            input += data;
            let boundary;
            while ((boundary = input.indexOf('\r\n')) >= 0) {
                const line = input.slice(0, boundary);
                input = input.slice(boundary + 2);
                if (message !== null) {
                    if (line === '.') {
                        if (report) {
                            const codes = [...new Set(message.join('\n').match(/BG-\d+/g))];
                            appendFileSync(report, JSON.stringify({ recipient, codes, status: 250 }) + '\n');
                        }
                        message = null;
                        reply('250 2.0.0 Accepted by the test mailbox');
                    } else {
                        message.push(line);
                    }
                } else if (/^(EHLO|HELO) /i.test(line)) {
                    reply('250-localhost\r\n250 8BITMIME');
                } else if (/^(MAIL FROM:|RSET$)/i.test(line)) {
                    accepted = false;
                    reply('250 2.1.0 OK');
                } else if (/^RCPT TO:/i.test(line)) {
                    accepted = line.toLowerCase() === `rcpt to:<${recipient}>`;
                    reply(accepted ? '250 2.1.5 OK' : '550 5.7.1 Only the test recipient is permitted');
                } else if (line === 'DATA' && accepted) {
                    message = [];
                    reply('354 End with <CRLF>.<CRLF>');
                } else if (line === 'QUIT') {
                    reply('221 2.0.0 Bye');
                    socket.end();
                } else if (line === 'NOOP') {
                    reply('250 2.0.0 OK');
                } else {
                    reply('503 5.5.1 Unexpected command');
                }
            }
        });
    });
    await new Promise((resolve, reject) => server.once('error', reject).listen(0, '127.0.0.1', resolve));
    return {
        port: server.address().port,
        async close() {
            for (const socket of sockets) socket.destroy();
            await new Promise(resolve => server.close(resolve));
        },
    };
}
