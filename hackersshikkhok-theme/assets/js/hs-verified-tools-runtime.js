/**
 * HackersShikkhok Verified Tool Runtime (Client WebCrypto + Server REST Fallback)
 * Executes deterministic algorithms in-browser where possible and bridges to
 * /wp-json/hackersshikkhok/v1/tools/execute for specialized security/SEO/engineering tools.
 */
(function (window) {
    'use strict';

    const MorseMap = {
        A: '.-', B: '-...', C: '-.-.', D: '-..', E: '.', F: '..-.', G: '--.', H: '....',
        I: '..', J: '.---', K: '-.-', L: '.-..', M: '--', N: '-.', O: '---', P: '.--.',
        Q: '--.-', R: '.-.', S: '...', T: '-', U: '..-', V: '...-', W: '.--', X: '-..-',
        Y: '-.--', Z: '--..', 0: '-----', 1: '.----', 2: '..---', 3: '...--', 4: '....-',
        5: '.....', 6: '-....', 7: '--...', 8: '---..', 9: '----.', ' ': '/'
    };

    function bytesToHex(buf) {
        return Array.from(new Uint8Array(buf)).map(b => b.toString(16).padStart(2, '0')).join('');
    }

    async function webCryptoHash(algo, text) {
        if (!window.crypto || !window.crypto.subtle) {
            throw new Error('WebCrypto unavailable in this browser context.');
        }
        const enc = new TextEncoder().encode(text);
        const digest = await window.crypto.subtle.digest(algo, enc);
        return bytesToHex(digest);
    }

    function decodeJwtPart(b64) {
        const pad = b64.replace(/-/g, '+').replace(/_/g, '/');
        const json = decodeURIComponent(escape(atob(pad + '==='.slice((pad.length + 3) % 4))));
        return JSON.parse(json);
    }

    function calcCidr(cidrStr) {
        const m = String(cidrStr || '').trim().match(/^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})\/(\d{1,2})$/);
        if (!m) throw new Error('Expected IPv4 CIDR format like 192.168.10.0/24');
        const octets = [Number(m[1]), Number(m[2]), Number(m[3]), Number(m[4])];
        const prefix = Number(m[5]);
        if (octets.some(o => o < 0 || o > 255) || prefix < 0 || prefix > 32) {
            throw new Error('Invalid IPv4 octet or prefix length (0-32).');
        }
        const ipInt = ((octets[0] << 24) >>> 0) + (octets[1] << 16) + (octets[2] << 8) + octets[3];
        const mask = prefix === 0 ? 0 : (0xffffffff << (32 - prefix)) >>> 0;
        const net = (ipInt & mask) >>> 0;
        const bcast = (net | (~mask >>> 0)) >>> 0;
        const fmt = n => [(n >>> 24) & 255, (n >>> 16) & 255, (n >>> 8) & 255, n & 255].join('.');
        const total = Math.pow(2, 32 - prefix);
        const usable = prefix >= 31 ? total : Math.max(0, total - 2);
        return [
            `CIDR Input:      ${cidrStr}`,
            `Network Address: ${fmt(net)}`,
            `Subnet Mask:     ${fmt(mask)}`,
            `Broadcast IP:    ${fmt(bcast)}`,
            `First Usable:    ${prefix >= 31 ? fmt(net) : fmt(net + 1)}`,
            `Last Usable:     ${prefix >= 31 ? fmt(bcast) : fmt(bcast - 1)}`,
            `Total IPs:       ${total.toLocaleString()}`,
            `Usable Hosts:    ${usable.toLocaleString()}`
        ].join('\n');
    }

    function calcPasswordEntropy(pwd) {
        let pool = 0;
        if (/[a-z]/.test(pwd)) pool += 26;
        if (/[A-Z]/.test(pwd)) pool += 26;
        if (/[0-9]/.test(pwd)) pool += 10;
        if (/[^a-zA-Z0-9]/.test(pwd)) pool += 33;
        const bits = pool > 0 ? (pwd.length * Math.log2(pool)) : 0;
        const verdict = bits >= 80 ? 'Very Strong' : bits >= 60 ? 'Strong' : bits >= 40 ? 'Moderate' : 'Weak';
        return [
            `Length:          ${pwd.length} characters`,
            `Character Pool:  ${pool} symbols`,
            `Entropy:         ${bits.toFixed(2)} bits`,
            `Strength Rating: ${verdict}`,
            `Notes:           Use >= 14 mixed characters or 4+ random diceware words for critical credentials.`
        ].join('\n');
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
    }

    function decodeHtml(str) {
        const el = document.createElement('textarea');
        el.innerHTML = str;
        return el.value;
    }

    function rot13(str) {
        return str.replace(/[a-zA-Z]/g, c => String.fromCharCode((c <= 'Z' ? 90 : 122) >= (c = c.charCodeAt(0) + 13) ? c : c - 26));
    }

    function atbash(str) {
        return str.replace(/[a-zA-Z]/g, c => {
            const base = c <= 'Z' ? 65 : 97;
            return String.fromCharCode(base + (25 - (c.charCodeAt(0) - base)));
        });
    }

    function parseKvText(str) {
        const map = {};
        const bodyLines = [];
        String(str || '').split(/\r?\n/).forEach(line => {
            const chunks = (line.includes('=') && line.includes(',') && !line.includes('http')) ? line.split(',') : [line];
            let matched = false;
            chunks.forEach(ch => {
                const m = ch.trim().match(/^([a-zA-Z0-9_.-]{1,32})\s*[:=]\s*(.+)$/);
                if (m) {
                    map[m[1].trim().toLowerCase().replace(/-/g, '_')] = m[2].trim().replace(/^["']|["']$/g, '');
                    matched = true;
                }
            });
            if (!matched) bodyLines.push(line);
        });
        return { map, body: bodyLines.join('\n').trim() || String(str || '') };
    }

    function base32Codec(input) {
        const alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        const bytes = new TextEncoder().encode(input);
        let bits = 0, value = 0, encoded = '';
        for (let i = 0; i < bytes.length; i++) {
            value = (value << 8) | bytes[i];
            bits += 8;
            while (bits >= 5) {
                encoded += alpha[(value >>> (bits - 5)) & 31];
                bits -= 5;
            }
        }
        if (bits > 0) encoded += alpha[(value << (5 - bits)) & 31];
        while (encoded.length % 8 !== 0) encoded += '=';

        let decodedStr = '';
        const clean = String(input).trim().toUpperCase().replace(/\s+/g, '').replace(/=+$/, '');
        if (clean.length >= 2 && /^[A-Z2-7]+$/.test(clean)) {
            let dbits = 0, dval = 0;
            const outBytes = [];
            for (let i = 0; i < clean.length; i++) {
                const idx = alpha.indexOf(clean[i]);
                if (idx === -1) break;
                dval = (dval << 5) | idx;
                dbits += 5;
                if (dbits >= 8) {
                    outBytes.push((dval >>> (dbits - 8)) & 255);
                    dbits -= 8;
                }
            }
            if (outBytes.length) {
                try {
                    decodedStr = new TextDecoder('utf-8', { fatal: false }).decode(new Uint8Array(outBytes));
                } catch (_) {
                    decodedStr = '';
                }
            }
        }
        return decodedStr ? `RFC 4648 Base32 Encoded:\n${encoded}\n\nDecoded UTF-8 String:\n${decodedStr}` : `RFC 4648 Base32 Encoded:\n${encoded}`;
    }

    async function executeClientNative(toolId, rawInput) {
        const id = String(toolId || '').toLowerCase();
        const val = String(rawInput || '');

        if (id === 'uuid-generator') {
            const out = [];
            for (let i = 0; i < 5; i++) {
                out.push(window.crypto && window.crypto.randomUUID ? window.crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
                    const r = Math.random() * 16 | 0;
                    return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
                }));
            }
            return { handled: true, mode: 'Client WebCrypto', output: out.join('\n') };
        }

        if (id === 'passphrase-generator') {
            const words = ['cyber', 'shield', 'kernel', 'vault', 'quantum', 'matrix', 'cipher', 'photon', 'beacon', 'warden', 'delta', 'socket', 'signal', 'vector', 'horizon', 'armor'];
            const pick = () => {
                const arr = [];
                const rnd = new Uint32Array(4);
                window.crypto.getRandomValues(rnd);
                for (let i = 0; i < 4; i++) arr.push(words[rnd[i] % words.length]);
                return arr.join('-');
            };
            return { handled: true, mode: 'Client WebCrypto', output: [pick(), pick(), pick()].join('\n') };
        }

        if (!val.trim()) {
            return { handled: true, mode: 'Validation', output: 'Error: Please enter input text or click Load Sample first.' };
        }

        if (id === 'json-formatter' || id === 'json-validator') {
            const parsed = JSON.parse(val);
            return {
                handled: true,
                mode: 'Client JSON Engine',
                output: (id === 'json-validator' ? '✓ VALID JSON\nKeys/Items: ' + (Array.isArray(parsed) ? parsed.length : Object.keys(parsed).length) + '\n\n' : '') + JSON.stringify(parsed, null, 2)
            };
        }

        if (id === 'base64-url-safe-codec') {
            const clean = val.trim();
            const isLikelyB64 = /^[A-Za-z0-9\-_+=]+$/.test(clean) && clean.length >= 4 && clean.length % 4 === 0;
            const b64 = btoa(unescape(encodeURIComponent(val))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
            let decoded = '';
            if (isLikelyB64) {
                try {
                    const pad = clean.replace(/-/g, '+').replace(/_/g, '/');
                    decoded = '\nDecoded UTF-8:\n' + decodeURIComponent(escape(atob(pad + '==='.slice((pad.length + 3) % 4))));
                } catch (_) {
                    decoded = '';
                }
            }
            return { handled: true, mode: 'Client RFC 4648', output: `URL-Safe Base64:\n${b64}${decoded}` };
        }

        if (id === 'uri-component-encoder') {
            return { handled: true, mode: 'Client URI', output: encodeURIComponent(val) };
        }
        if (id === 'uri-component-decoder') {
            return { handled: true, mode: 'Client URI', output: decodeURIComponent(val) };
        }
        if (id === 'url-parser-tool') {
            const u = new URL(val.trim());
            const params = {};
            u.searchParams.forEach((v, k) => { params[k] = v; });
            return {
                handled: true,
                mode: 'Client URL Parser',
                output: JSON.stringify({
                    href: u.href,
                    protocol: u.protocol,
                    hostname: u.hostname,
                    port: u.port || '(default)',
                    pathname: u.pathname,
                    hash: u.hash,
                    queryParams: params
                }, null, 2)
            };
        }

        if (id === 'html-entity-encoder') {
            return { handled: true, mode: 'Client DOM', output: escapeHtml(val) };
        }
        if (id === 'html-entity-decoder') {
            return { handled: true, mode: 'Client DOM', output: decodeHtml(val) };
        }
        if (id === 'html-tag-stripper') {
            const doc = new DOMParser().parseFromString(val, 'text/html');
            return { handled: true, mode: 'Client DOMParser', output: (doc.body.textContent || '').trim() };
        }
        if (id === 'html-link-extractor') {
            const doc = new DOMParser().parseFromString(val, 'text/html');
            const links = Array.from(doc.querySelectorAll('a[href]')).map(a => `${a.textContent.trim() || '(no text)'} -> ${a.getAttribute('href')}`);
            return { handled: true, mode: 'Client DOMParser', output: links.length ? links.join('\n') : 'No <a href="..."> links detected.' };
        }
        if (id === 'html-minifier' || id === 'css-minifier') {
            return { handled: true, mode: 'Client Minifier', output: val.replace(/\/\*[\s\S]*?\*\/|<!--[\s\S]*?-->/g, '').replace(/\s+/g, ' ').replace(/\s*([{};:,>])\s*/g, '$1').trim() };
        }

        if (id === 'sha1-hash-generator') {
            return { handled: true, mode: 'Client WebCrypto', output: 'SHA-1: ' + await webCryptoHash('SHA-1', val) };
        }
        if (id === 'sha256-hash-generator') {
            return { handled: true, mode: 'Client WebCrypto', output: 'SHA-256: ' + await webCryptoHash('SHA-256', val) };
        }
        if (id === 'sha512-hash-generator') {
            return { handled: true, mode: 'Client WebCrypto', output: 'SHA-512: ' + await webCryptoHash('SHA-512', val) };
        }
        if (id === 'hash-generator') {
            const [s1, s256, s512] = await Promise.all([
                webCryptoHash('SHA-1', val),
                webCryptoHash('SHA-256', val),
                webCryptoHash('SHA-512', val)
            ]);
            return { handled: true, mode: 'Client WebCrypto', output: `SHA-1:\n${s1}\n\nSHA-256:\n${s256}\n\nSHA-512:\n${s512}` };
        }

        if (id === 'jwt-inspector-tool') {
            const parts = val.trim().split('.');
            if (parts.length !== 3) throw new Error('Valid JWT must have 3 dot-separated segments (header.payload.signature).');
            const header = decodeJwtPart(parts[0]);
            const payload = decodeJwtPart(parts[1]);
            return {
                handled: true,
                mode: 'Client JWT Decoder',
                output: `HEADER:\n${JSON.stringify(header, null, 2)}\n\nPAYLOAD:\n${JSON.stringify(payload, null, 2)}\n\nSIGNATURE SEGMENT:\n${parts[2]}`
            };
        }

        if (id === 'password-entropy-calculator' || id === 'password-strength-meter') {
            return { handled: true, mode: 'Client Entropy Math', output: calcPasswordEntropy(val) };
        }
        if (id === 'cidr-subnet-calculator') {
            return { handled: true, mode: 'Client Bitwise Subnet', output: calcCidr(val) };
        }
        if (id === 'ipv4-to-binary-converter') {
            const m = val.trim().match(/^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})$/);
            if (!m) throw new Error('Enter a valid IPv4 address like 192.168.1.1');
            const octs = [m[1], m[2], m[3], m[4]].map(Number);
            if (octs.some(o => o > 255)) throw new Error('Octets must be between 0 and 255.');
            return {
                handled: true,
                mode: 'Client Bitwise IPv4',
                output: `Binary: ${octs.map(o => o.toString(2).padStart(8, '0')).join('.')}\nHex:    ${octs.map(o => o.toString(16).padStart(2, '0').toUpperCase()).join(':')}`
            };
        }

        if (id === 'base32-encoder-decoder') {
            return { handled: true, mode: 'Client RFC 4648 Base32', output: base32Codec(val) };
        }
        if (id === 'rot13-encoder-decoder') {
            return { handled: true, mode: 'Client Cipher', output: rot13(val) };
        }
        if (id === 'atbash-cipher-tool') {
            return { handled: true, mode: 'Client Cipher', output: atbash(val) };
        }
        if (id === 'caesar-cipher-tool') {
            const parsed = parseKvText(val);
            const shift = parsed.map.shift !== undefined ? parseInt(parsed.map.shift, 10) || 3 : 3;
            const src = parsed.map.text || parsed.body;
            const res = src.replace(/[a-zA-Z]/g, c => {
                const base = c <= 'Z' ? 65 : 97;
                return String.fromCharCode((((c.charCodeAt(0) - base + shift) % 26) + 26) % 26 + base);
            });
            return { handled: true, mode: 'Client Caesar (shift=' + shift + ')', output: `Shift: ${shift}\nResult:\n${res}` };
        }
        if (id === 'vigenere-cipher-tool') {
            const parsed = parseKvText(val);
            const key = (parsed.map.key || 'CYBER').toUpperCase().replace(/[^A-Z]/g, '') || 'KEY';
            const src = parsed.map.text || parsed.body;
            let ki = 0;
            const res = src.replace(/[a-zA-Z]/g, c => {
                const base = c <= 'Z' ? 65 : 97;
                const shift = key.charCodeAt(ki++ % key.length) - 65;
                return String.fromCharCode(((c.charCodeAt(0) - base + shift) % 26) + base);
            });
            return { handled: true, mode: 'Client Vigenère (key=' + key + ')', output: `Key: ${key}\nResult:\n${res}` };
        }
        if (id === 'text-to-binary-converter') {
            return { handled: true, mode: 'Client Binary', output: Array.from(val).map(ch => ch.charCodeAt(0).toString(2).padStart(8, '0')).join(' ') };
        }
        if (id === 'binary-to-text-converter') {
            const txt = val.trim().split(/\s+/).map(b => String.fromCharCode(parseInt(b, 2))).join('');
            return { handled: true, mode: 'Client Binary', output: txt };
        }
        if (id === 'hex-string-converter') {
            const clean = val.trim();
            if (/^([0-9a-fA-F]{2}\s*)+$/.test(clean) && clean.replace(/\s+/g, '').length % 2 === 0) {
                const hexClean = clean.replace(/\s+/g, '');
                const decoded = hexClean.match(/.{2}/g).map(h => String.fromCharCode(parseInt(h, 16))).join('');
                return { handled: true, mode: 'Client Hex', output: `Decoded ASCII/UTF-8:\n${decoded}` };
            }
            const hexOut = Array.from(new TextEncoder().encode(val)).map(b => b.toString(16).padStart(2, '0')).join(' ');
            return { handled: true, mode: 'Client Hex', output: `Hex Bytes:\n${hexOut}` };
        }
        if (id === 'morse-code-generator') {
            const morse = val.toUpperCase().split('').map(c => MorseMap[c] || c).join(' ');
            return { handled: true, mode: 'Client Morse', output: morse };
        }
        if (id === 'text-to-file') {
            const trimmed = val.trim();
            const words = trimmed ? trimmed.split(/\s+/).length : 0;
            const lines = val ? val.split(/\r\n|\r|\n/).length : 0;
            const bytes = new TextEncoder().encode(val).length;
            return {
                handled: true,
                mode: 'Browser Blob UTF-8',
                output: `✓ Ready to export (${val.length} chars · ${words} words · ${lines} lines · ${bytes} bytes)\n\n${val}`
            };
        }
        if (id === 'word-counter') {
            const trimmed = val.trim();
            const words = trimmed ? trimmed.split(/\s+/).length : 0;
            const charsNoSpace = val.replace(/\s+/g, '').length;
            const lines = val ? val.split(/\r\n|\r|\n/).length : 0;
            const paragraphs = trimmed ? trimmed.split(/\n\s*\n/).filter(Boolean).length : 0;
            const sentences = trimmed ? trimmed.split(/[.!?।]+/).filter(s => s.trim().length > 0).length : 0;
            const bytes = new TextEncoder().encode(val).length;
            const readSec = Math.max(1, Math.ceil((words / 200) * 60));
            return {
                handled: true,
                mode: 'Client Metrics Engine',
                output: [
                    `Words:                   ${words.toLocaleString()}`,
                    `Characters (with space): ${val.length.toLocaleString()}`,
                    `Characters (no spaces):  ${charsNoSpace.toLocaleString()}`,
                    `Lines:                   ${lines.toLocaleString()}`,
                    `Paragraphs:              ${paragraphs.toLocaleString()}`,
                    `Sentences:               ${sentences.toLocaleString()}`,
                    `UTF-8 Byte Size:         ${bytes.toLocaleString()} bytes`,
                    `Est. Reading Time:       ${words === 0 ? '0s' : (readSec >= 60 ? Math.floor(readSec / 60) + 'm ' + (readSec % 60) + 's' : readSec + 's')}`
                ].join('\n')
            };
        }
        if (id === 'case-converter') {
            const cleanWords = val.trim().replace(/[^a-zA-Z0-9]+/g, ' ').trim().split(/\s+/).filter(Boolean);
            const titleCase = val.replace(/\w\S*/g, w => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase());
            const camelCase = cleanWords.map((w, i) => i === 0 ? w.toLowerCase() : w.charAt(0).toUpperCase() + w.slice(1).toLowerCase()).join('');
            const snakeCase = cleanWords.map(w => w.toLowerCase()).join('_');
            const kebabCase = cleanWords.map(w => w.toLowerCase()).join('-');
            return {
                handled: true,
                mode: 'Client Text Transform',
                output: [
                    `UPPERCASE:\n${val.toUpperCase()}`,
                    `\nlowercase:\n${val.toLowerCase()}`,
                    `\nTitle Case:\n${titleCase}`,
                    `\ncamelCase:\n${camelCase}`,
                    `\nsnake_case:\n${snakeCase}`,
                    `\nkebab-case:\n${kebabCase}`
                ].join('\n')
            };
        }
        if (id === 'text-diff-checker') {
            const parts = val.split('---SPLIT---');
            if (parts.length < 2) {
                return { handled: true, mode: 'Diff Engine', output: 'Separate your original text and updated text using a line containing: ---SPLIT---' };
            }
            const aLines = parts[0].trim().split(/\r\n|\r|\n/);
            const bLines = parts[1].trim().split(/\r\n|\r|\n/);
            const maxLen = Math.max(aLines.length, bLines.length);
            const diffOut = [];
            let changed = 0;
            for (let i = 0; i < maxLen; i++) {
                const a = aLines[i];
                const b = bLines[i];
                if (a === b) {
                    diffOut.push(`  L${i + 1}: ${a ?? ''}`);
                } else {
                    changed++;
                    if (a !== undefined) diffOut.push(`- L${i + 1}: ${a}`);
                    if (b !== undefined) diffOut.push(`+ L${i + 1}: ${b}`);
                }
            }
            return { handled: true, mode: 'Client Line Diff', output: `Differences found on ${changed} line(s):\n\n` + diffOut.join('\n') };
        }
        if (id === 'markdown-to-html') {
            let html = escapeHtml(val)
                .replace(/^### (.+)$/gm, '<h3>$1</h3>')
                .replace(/^## (.+)$/gm, '<h2>$1</h2>')
                .replace(/^# (.+)$/gm, '<h1>$1</h1>')
                .replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>')
                .replace(/\*(.+?)\*/g, '<em>$1</em>')
                .replace(/`([^`]+)`/g, '<code>$1</code>')
                .replace(/\[([^\]]+)\]\((https?:\/\/[^)]+)\)/g, '<a href="$2" rel="noopener noreferrer">$1</a>')
                .replace(/^- (.+)$/gm, '<li>$1</li>');
            html = html.replace(/(<li>.*<\/li>\n?)+/g, m => `<ul>\n${m}</ul>\n`);
            return { handled: true, mode: 'Client Markdown', output: html };
        }
        if (id === 'password-generator') {
            const len = Math.max(8, Math.min(64, parseInt(val.trim(), 10) || 18));
            const charset = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_=+[]{}';
            const makePwd = () => {
                const arr = new Uint32Array(len);
                window.crypto.getRandomValues(arr);
                return Array.from(arr, n => charset[n % charset.length]).join('');
            };
            const list = [makePwd(), makePwd(), makePwd(), makePwd(), makePwd()];
            const entropy = (len * Math.log2(charset.length)).toFixed(1);
            return { handled: true, mode: 'WebCrypto CSPRNG', output: `Generated ${len}-char passwords (${entropy} bits entropy):\n\n` + list.join('\n') };
        }
        if (id === 'unix-timestamp-converter') {
            let num = Number(val.trim());
            let d;
            if (!Number.isNaN(num) && val.trim() !== '') {
                if (num < 1e11) num *= 1000;
                d = new Date(num);
            } else {
                d = new Date(val.trim());
            }
            if (Number.isNaN(d.getTime())) throw new Error('Enter a Unix epoch number (e.g. 1763356800) or ISO date string.');
            const bdt = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Dhaka', dateStyle: 'full', timeStyle: 'long' }).format(d);
            return {
                handled: true,
                mode: 'Client Epoch Engine',
                output: [
                    `Unix (Seconds):      ${Math.floor(d.getTime() / 1000)}`,
                    `Unix (Milliseconds): ${d.getTime()}`,
                    `ISO-8601 (UTC):      ${d.toISOString()}`,
                    `Dhaka (BDT +06:00):  ${bdt}`
                ].join('\n')
            };
        }
        if (id === 'color-contrast-checker') {
            const hexes = val.match(/#[0-9a-fA-F]{6}\b/g);
            if (!hexes || hexes.length < 2) throw new Error('Provide two 6-digit HEX colors (e.g. #20DCC5 on #080D17).');
            const lum = hex => {
                const rgb = [1, 3, 5].map(i => {
                    let c = parseInt(hex.slice(i, i + 2), 16) / 255;
                    return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
                });
                return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
            };
            const l1 = lum(hexes[0]);
            const l2 = lum(hexes[1]);
            const ratio = (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
            return {
                handled: true,
                mode: 'Client WCAG 2.1',
                output: [
                    `Foreground / Color 1: ${hexes[0].toUpperCase()}`,
                    `Background / Color 2: ${hexes[1].toUpperCase()}`,
                    `Contrast Ratio:       ${ratio.toFixed(2)}:1`,
                    `WCAG AA Normal Text:  ${ratio >= 4.5 ? 'PASS (>= 4.5:1)' : 'FAIL (< 4.5:1)'}`,
                    `WCAG AAA Normal Text: ${ratio >= 7.0 ? 'PASS (>= 7.0:1)' : 'FAIL (< 7.0:1)'}`,
                    `WCAG AA Large Text:   ${ratio >= 3.0 ? 'PASS (>= 3.0:1)' : 'FAIL (< 3.0:1)'}`
                ].join('\n')
            };
        }
        if (id === 'csv-json-converter') {
            const trim = val.trim();
            if (trim.startsWith('[') || trim.startsWith('{')) {
                const parsed = JSON.parse(trim);
                const rows = Array.isArray(parsed) ? parsed : [parsed];
                const headers = Array.from(new Set(rows.flatMap(r => Object.keys(r || {}))));
                const csv = [headers.join(',')].concat(rows.map(r => headers.map(h => JSON.stringify(r[h] ?? '')).join(','))).join('\n');
                return { handled: true, mode: 'Client JSON -> CSV', output: csv };
            }
            const lines = trim.split(/\r\n|\r|\n/).filter(Boolean);
            if (lines.length < 2) throw new Error('Provide CSV with header row + at least one data row.');
            const headers = lines[0].split(',').map(s => s.trim());
            const objects = lines.slice(1).map(l => {
                const cols = l.split(',').map(s => s.trim());
                const obj = {};
                headers.forEach((h, idx) => { obj[h] = cols[idx] ?? ''; });
                return obj;
            });
            return { handled: true, mode: 'Client CSV -> JSON', output: JSON.stringify(objects, null, 2) };
        }
        if (id === 'regex-tester') {
            const parts = val.split('---TEST---');
            if (parts.length < 2) throw new Error('Enter /pattern/flags followed by ---TEST--- and sample text.');
            const rawPat = parts[0].trim();
            const m = rawPat.match(/^\/(.+)\/([gimsuy]*)$/);
            const rx = m ? new RegExp(m[1], m[2] || 'g') : new RegExp(rawPat, 'g');
            const sample = parts[1].trim();
            const matches = Array.from(sample.matchAll(rx.flags.includes('g') ? rx : new RegExp(rx.source, rx.flags + 'g')));
            return {
                handled: true,
                mode: 'Client RegExp',
                output: `Total Matches: ${matches.length}\n\n` + (matches.length ? matches.map((hit, idx) => `[#${idx + 1}] "${hit[0]}" at index ${hit.index}`).join('\n') : 'No matches found.')
            };
        }
        if (id === 'slug-generator') {
            const slug = val.toLowerCase().normalize('NFKD').replace(/[^\w\s-]/g, '').trim().replace(/[\s_-]+/g, '-').replace(/^-+|-+$/g, '');
            return { handled: true, mode: 'Client SEO Slug', output: slug || 'untitled-slug' };
        }
        if (id === 'ohms-law-calculator') {
            const vm = val.match(/v\s*=\s*([\d.]+)/i);
            const rm = val.match(/r\s*=\s*([\d.]+)/i);
            const im = val.match(/i\s*=\s*([\d.]+)/i);
            const v = vm ? parseFloat(vm[1]) : 12;
            const r = rm ? parseFloat(rm[1]) : (im && parseFloat(im[1]) > 0 ? v / parseFloat(im[1]) : 470);
            const i = im ? parseFloat(im[1]) : (r > 0 ? v / r : 0);
            return {
                handled: true,
                mode: 'Client Ohm Law',
                output: `Voltage (V):    ${v} V\nResistance (R): ${r} Ω\nCurrent (I):    ${i.toFixed(4)} A (${(i * 1000).toFixed(2)} mA)\nPower (P):      ${(v * i).toFixed(4)} W`
            };
        }
        if (id === 'resistor-color-code') {
            const map = { black: 0, brown: 1, red: 2, orange: 3, yellow: 4, green: 5, blue: 6, violet: 7, grey: 8, gray: 8, white: 9 };
            const bands = val.toLowerCase().split(/[\s,]+/).filter(Boolean);
            const b1 = map[bands[0]] ?? 1;
            const b2 = map[bands[1]] ?? 0;
            const mul = map[bands[2]] ?? 2;
            const ohms = (b1 * 10 + b2) * Math.pow(10, mul);
            const pretty = ohms >= 1e6 ? (ohms / 1e6) + ' MΩ' : ohms >= 1000 ? (ohms / 1000) + ' kΩ' : ohms + ' Ω';
            return { handled: true, mode: 'Client Resistor Decoder', output: `Resistance: ${pretty} (${ohms.toLocaleString()} Ω)\nBands parsed: ${bands.join(' - ')}` };
        }
        if (id === 'css-clamp-calculator') {
            const p = parseKvText(val).map;
            const minPx = parseFloat(p.min_px || '16') || 16;
            const maxPx = parseFloat(p.max_px || '24') || 24;
            const minVw = parseFloat(p.min_vw || '320') || 320;
            const maxVw = Math.max(minVw + 100, parseFloat(p.max_vw || '1200') || 1200);
            const slope = (maxPx - minPx) / (maxVw - minVw);
            const yInt = -minVw * slope + minPx;
            const css = `font-size: clamp(${(minPx / 16).toFixed(4).replace(/\.?0+$/, '')}rem, ${(yInt / 16).toFixed(4)}rem + ${(slope * 100).toFixed(4)}vw, ${(maxPx / 16).toFixed(4).replace(/\.?0+$/, '')}rem);`;
            return { handled: true, mode: 'Client CSS Clamp', output: `${css}\n\nViewport Range: ${minVw}px -> ${maxVw}px\nFont Range:     ${minPx}px -> ${maxPx}px` };
        }
        if (id === 'web-vitals-calculator') {
            const p = parseKvText(val).map;
            const lcp = parseFloat(p.lcp || '1.8');
            const inp = parseFloat(p.inp || p.fid || '45');
            const cls = parseFloat(p.cls || '0.04');
            const lcpVerdict = lcp <= 2.5 ? 'GOOD (<= 2.5s)' : lcp <= 4.0 ? 'NEEDS IMPROVEMENT' : 'POOR (> 4.0s)';
            const inpVerdict = inp <= 200 ? 'GOOD (<= 200ms)' : inp <= 500 ? 'NEEDS IMPROVEMENT' : 'POOR (> 500ms)';
            const clsVerdict = cls <= 0.1 ? 'GOOD (<= 0.1)' : cls <= 0.25 ? 'NEEDS IMPROVEMENT' : 'POOR (> 0.25)';
            const pass = lcp <= 2.5 && inp <= 200 && cls <= 0.1;
            return {
                handled: true,
                mode: 'Client Core Web Vitals',
                output: [
                    `LCP (${lcp}s):    ${lcpVerdict}`,
                    `INP (${inp}ms):  ${inpVerdict}`,
                    `CLS (${cls}):    ${clsVerdict}`,
                    `Overall CWV: ${pass ? 'PASS (Eligible for Ranking Signal Boost)' : 'FAIL (Optimize flagged metric)'}`
                ].join('\n')
            };
        }
        if (id === 'gcode-stats') {
            const lines = val.split(/\r\n|\r|\n/).map(l => l.trim().toUpperCase()).filter(Boolean);
            const g0 = lines.filter(l => l.startsWith('G0')).length;
            const g1 = lines.filter(l => l.startsWith('G1')).length;
            const g23 = lines.filter(l => l.startsWith('G2') || l.startsWith('G3')).length;
            return { handled: true, mode: 'Client G-Code Parser', output: `Total Lines: ${lines.length}\nRapid (G0): ${g0}\nLinear (G1): ${g1}\nArcs (G2/G3): ${g23}` };
        }

        // Intelligent client-side support for dynamically drip-published Extra / NextGen / Master1000 slugs
        if (id.includes('jwt')) {
            const parts = val.trim().split('.');
            if (parts.length === 3) {
                const header = decodeJwtPart(parts[0]);
                const payload = decodeJwtPart(parts[1]);
                return { handled: true, mode: 'Client JWT Inspector', output: `HEADER:\n${JSON.stringify(header, null, 2)}\n\nPAYLOAD:\n${JSON.stringify(payload, null, 2)}` };
            }
        }
        if (id.includes('uuid')) {
            const out = [];
            for (let i = 0; i < 5; i++) {
                out.push(window.crypto && window.crypto.randomUUID ? window.crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => ((c === 'x' ? Math.random() * 16 | 0 : (Math.random() * 16 | 0) & 0x3 | 0x8)).toString(16)));
            }
            return { handled: true, mode: 'Client WebCrypto UUID', output: out.join('\n') };
        }
        if (id.includes('sha256') || id.includes('sha-256') || id.includes('hasher') || id.includes('checksum')) {
            const s256 = await webCryptoHash('SHA-256', val);
            const s512 = await webCryptoHash('SHA-512', val);
            return { handled: true, mode: 'Client WebCrypto Hash', output: `SHA-256:\n${s256}\n\nSHA-512:\n${s512}` };
        }

        return { handled: false };
    }

    function formatServerResult(data) {
        if (!data) return 'No response returned.';
        if (typeof data === 'string') return data;
        if (data.result && typeof data.result === 'string') return data.result;
        if (data.output && typeof data.output === 'string') return data.output;
        return JSON.stringify(data, null, 2);
    }

    window.HS_VERIFIED_TOOLS_RUNTIME = {
        execute: async function (toolId, inputVal, restBase, restNonce) {
            try {
                const clientRes = await executeClientNative(toolId, inputVal);
                if (clientRes.handled) {
                    return { success: true, mode: clientRes.mode, output: clientRes.output };
                }
            } catch (err) {
                return { success: false, mode: 'Client Error', output: 'Execution Error: ' + err.message };
            }

            // Fallback cleanly to the 125 real PHP processors in ToolExecutionEngine.php
            try {
                const endpoint = String(restBase || '/wp-json/hackersshikkhok/v1').replace(/\/$/, '') + '/tools/execute';
                const res = await fetch(endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-WP-Nonce': restNonce || ''
                    },
                    body: JSON.stringify({ tool_id: toolId, payload: inputVal })
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    return {
                        success: false,
                        mode: 'Server Engine',
                        output: 'Error: ' + (json.error || json.message || 'Tool execution rejected.')
                    };
                }
                return {
                    success: true,
                    mode: 'Server Engine (' + (json.duration_ms ?? json.execution_time_ms ?? 1) + 'ms)',
                    output: formatServerResult(json.data || json)
                };
            } catch (netErr) {
                return { success: false, mode: 'Network Error', output: 'Network error executing tool: ' + netErr.message };
            }
        }
    };
})(window);
