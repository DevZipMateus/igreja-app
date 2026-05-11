import mysql from 'mysql2/promise';

/* 
  DATABASE LAYER - PRODUCTION VERSION (MYSQL OPTIMIZED)
*/

let pool: mysql.Pool | null = null;

if (process.env.DATABASE_URL) {
  try {
    const url = process.env.DATABASE_URL.replace('postgres://', 'mysql://').replace('postgresql://', 'mysql://');
    pool = mysql.createPool({
      uri: url,
      waitForConnections: true,
      connectionLimit: 10,
      queueLimit: 0,
      // Força o MySQL a tratar números grandes e decimais como strings para evitar erros de tipo no JS
      supportBigNumbers: true,
      bigNumberStrings: true
    });
  } catch (err) {
    console.error('MySQL Pool Error:', err);
  }
}

export async function query<T = any>(text: string, params?: any[]): Promise<T[]> {
  if (!pool) return [];

  try {
    let sql = text.replace(/\$\d+/g, '?');
    sql = sql.split(/RETURNING/i)[0].trim();

    const [result] = await pool.execute(sql, params);

    if (sql.toLowerCase().startsWith('select')) {
      // GARANTE QUE O ID SEJA SEMPRE STRING PARA O FRONTEND
      const rows = (result as any[]).map(row => {
        if (row.id !== undefined && row.id !== null) {
          row.id = String(row.id);
        }
        return row;
      });
      return rows as T[];
    }

    if (result && typeof result === 'object' && 'insertId' in result) {
      return [{ id: String((result as any).insertId), ...params }] as any;
    }

    return [result] as any;
  } catch (err: any) {
    console.error('DATABASE ERROR:', { sql: text, error: err.message });
    throw err;
  }
}

export async function queryOne<T = any>(text: string, params?: any[]): Promise<T | null> {
  const rows = await query<T>(text, params);
  if (!rows || rows.length === 0) return null;
  return rows[0] as T;
}

export function getFullState() { return {}; }
export function setFullState(s: any) { }

export default { query, queryOne, getFullState, setFullState };
