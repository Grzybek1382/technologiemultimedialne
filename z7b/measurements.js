function parseMeasurements(data, format) {
    let values;
    if (format === 'csv') values = data.split('\t');
    else if (format === 'json') {
        const obj = JSON.parse(data); values = [1,2,3,4,5].map(i => obj['x'+i]);
    } else if (format === 'xml') {
        const xml = new DOMParser().parseFromString(data, 'application/xml');
        if (xml.querySelector('parsererror')) throw new Error('Niepoprawny XML');
        values = [1,2,3,4,5].map(i => xml.querySelector('x'+i)?.textContent);
    } else throw new Error('Nieznany format');
    if (values.length !== 5 || values.some(v => v === null || v === undefined || String(v).trim()==='' || !Number.isFinite(Number(v)))) throw new Error('Oczekiwano pięciu liczb');
    return values.map(Number);
}
