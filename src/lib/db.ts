import mysql from 'mysql2/promise';

/* 
  DATABASE LAYER - PRODUCTION VERSION (ULTRA-COMPATIBLE MYSQL)
*/

let pool: mysql.Pool | null = null;

if (process.env.DATABASE_URL) {
  try {
    const url = process.env.DATABASE_URL.replace('postgres://', 'mysql://').replace('postgresql://', 'mysql://');
    pool = mysql.createPool({
      uri: url,
      waitForConnections: true,
      connectionLimit: 5, // Reduzido para evitar sobrecarga na Hostinger
      queueLimit: 0,
      enableKeepAlive: true,
      keepAliveInitialDelay: 0
    });
    console.log('MySQL Pool Initialized');
  } catch (err) {
    console.error('MySQL Pool Error:', err);
  }
}

export async function query<T = any>(text: string, params?: any[]): Promise<T[]> {
  if (!pool) return [];

  try {
    // 1. Tradução agressiva: Troca $1, $2... por ?
    let sql = text.replace(/\$\d+/g, '?');
    
    // 2. Remove RETURNING de forma definitiva (MySQL odeia isso)
    if (sql.toLowerCase().includes('returning')) {
      sql = sql.split(/returning/i)[0].trim();
    }

    // 3. Usa .query em vez de .execute para máxima compatibilidade
    const [result] = await pool.query(sql, params || []);

    // 4. Trata o retorno de SELECT
    if (Array.isArray(result)) {
      return result.map((row: any) => {
        if (row.id !== undefined) row.id = String(row.id);
        return row;
      }) as T[];
    }

    // 5. Trata o retorno de INSERT (Faz o contador subir!)
    if (result && typeof result === 'object' && 'insertId' in result) {
      const insertId = String((result as any).insertId);
      return [{ id: insertId }] as any;
    }

    return [result] as any;
  } catch (err: any) {
    console.error('!!! DATABASE ERROR !!!');
    console.error('SQL:', text);
    console.error('MSG:', err.message);
    throw err;
  }
}

export async function queryOne<T = any>(text: string, params?: any[]): Promise<T | null> {
  const rows = await query<T>(text, params);
  return rows.length > 0 ? rows[0] : null;
}

export function getFullState() { return {}; }
export function setFullState(s: any) { }

export default { query, queryOne, getFullState, setFullState };
