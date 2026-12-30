import { createWorker } from 'tesseract.js';
import corePath from 'tesseract.js-core/tesseract-core.wasm.js?url';
import languageData from '@tesseract.js-data/eng/4.0.0_best_int/eng.traineddata.gz?url';

let worker;

const bank = [
    [/\bBCA\b/i, 'Bank Central Asia (BCA)'], [/\bBRI\b/i, 'Bank Rakyat Indonesia (BRI)'],
    [/\bBNI\b/i, 'Bank Negara Indonesia (BNI)'], [/\bBTN\b/i, 'Bank Tabungan Negara (BTN)'],
    [/\bMANDIRI\b/i, 'Bank Mandiri'], [/\bBSI\b/i, 'Bank Syariah Indonesia (BSI)'],
    [/\bCIMB(?:\s+NIAGA)?\b/i, 'Bank CIMB Niaga'], [/\bPERMATA\b/i, 'Bank Permata'],
    [/\bDANAMON\b/i, 'Bank Danamon'], [/\bJAGO\b/i, 'Bank Jago'], [/\bSEABANK\b/i, 'Bank Seabank Indonesia'],
];

const nextLine = (lines, pattern) => {
    const index = lines.findIndex((line) => pattern.test(line));
    if (index < 0) return '';
    const sameLine = lines[index].replace(pattern, '').replace(/^\s*[:\-]\s*/, '').trim();
    return sameLine || (lines[index + 1] || '').trim();
};

const number = (value) => {
    const clean = value.replace(/[^\d.,]/g, '');
    if (!clean) return null;
    const digits = clean.replace(/\D/g, '');
    return digits.length >= 3 ? Number(digits) : null;
};

const tanggal = (value) => {
    const numeric = value.match(/\b(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{2,4})\b/);
    if (numeric) {
        const [, day, month, year] = numeric;
        return `${year.length === 2 ? `20${year}` : year}-${month.padStart(2, '0')}-${day.padStart(2, '0')}`;
    }

    const months = { jan: 1, januari: 1, feb: 2, februari: 2, mar: 3, maret: 3, apr: 4, april: 4, mei: 5, may: 5, jun: 6, juni: 6, jul: 7, juli: 7, agu: 8, agustus: 8, aug: 8, sep: 9, september: 9, okt: 10, oktober: 10, oct: 10, nov: 11, november: 11, des: 12, desember: 12, dec: 12, december: 12 };
    const written = value.match(/\b(\d{1,2})\s+([a-z]+)\.?\s+(\d{4})\b/i);
    if (!written || !months[written[2].toLowerCase()]) return null;
    return `${written[3]}-${String(months[written[2].toLowerCase()]).padStart(2, '0')}-${written[1].padStart(2, '0')}`;
};

const extract = (text) => {
    const lines = text.split(/\r?\n/).map((line) => line.replace(/\s+/g, ' ').trim()).filter(Boolean);
    const compact = lines.join('\n');
    const result = {};
    const nominal = compact.match(/(?:RP|IDR)\s*([\d.,]+)/i)
        || compact.match(/(?:TOTAL|NOMINAL|JUMLAH(?:\s+TRANSFER)?|TRANSACTION\s+AMOUNT)\s*[:\-]?\s*(?:RP|IDR)?\s*([\d.,]+)/i);
    if (nominal) result.nominal = number(nominal[1]);

    const reference = nextLine(lines, /(?:NO\.?\s*)?(?:REF(?:ERENSI)?|TRANSAKSI|REFERENCE|TRANSACTION\s*ID)\b/i);
    if (reference) result.no_bukti = reference.match(/[A-Z0-9][A-Z0-9\-/]{4,}/i)?.[0] || '';

    const penyetor = nextLine(lines, /(?:NAMA\s+)?(?:PENGIRIM|PENYETOR|SENDER)\b|\b(?:DARI|FROM)\b/i);
    const atasNama = penyetor.match(/(?:\bA\/?N\b|ATAS\s+NAMA|\bNAMA\b)\s*[:\-]?\s*([a-z][a-z .,'-]{2,})/i)?.[1];
    const nama = (atasNama || penyetor).replace(/^[:\-\s]+/, '').trim();
    if (nama && !/^(BANK|REKENING|ACCOUNT|TRANSFER|KEPADA|TUJUAN)/i.test(nama) && /[a-z]/i.test(nama)) result.nama_penyetor = nama.slice(0, 100);

    const teksTanggal = nextLine(lines, /\b(?:TANGGAL|DATE|WAKTU|TIME)\b/i);
    const hasilTanggal = tanggal(teksTanggal) || tanggal(compact);
    if (hasilTanggal) result.tanggal = hasilTanggal;

    const matchedBank = bank.find(([pattern]) => pattern.test(compact));
    if (matchedBank) result.bank_penyetor = matchedBank[1];
    return result;
};

export async function bacaBuktiPembayaran(file, onProgress = () => {}) {
    worker ??= createWorker('eng', 1, {
        corePath,
        langPath: new URL('.', languageData).href,
        logger: ({ status, progress }) => onProgress(status, progress),
    });
    const instance = await worker;
    const { data } = await instance.recognize(file);
    return extract(data.text || '');
}
