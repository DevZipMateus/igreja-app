import mysql from 'mysql2/promise';

/* 
  DATABASE LAYER - PRODUCTION VERSION (FINAL STABLE)
*/

let pool: mysql.Pool | null = null;

if (process.env.DATABASE_URL) {
  try {
    const url = process.env.DATABASE_URL.replace('postgres://', 'mysql://').replace('postgresql://', 'mysql://');
    pool = mysql.createPool({
      uri: url,
      waitForConnections: true,
      connectionLimit: 5,
      queueLimit: 0,
      enableKeepAlive: true,
      keepAliveInitialDelay: 0
    });
  } catch (err) {
    console.error('MySQL Pool Error:', err);
  }
}

export async function query<T = any>(text: string, params?: any[]): Promise<T[]> {
  if (!pool) return [];

  try {
    let sql = text.replace(/\$\d+/g, '?');
    
    const isInsert = sql.toLowerCase().trim().startsWith('insert');
    let tableName = '';
    if (isInsert) {
      const match = sql.match(/into\s+([^\s\(]+)/i);
      if (match) tableName = match[1];
    }

    sql = sql.split(/returning/i)[0].trim();

    const [result] = await pool.query(sql, params || []);

    if (Array.isArray(result)) {
      return (result as any[]).map((row: any) => {
        if (row && typeof row === 'object' && 'id' in row) {
          row.id = String(row.id);
        }
        return row;
      }) as T[];
    }

    if (isInsert && result && 'insertId' in (result as any)) {
      const insertId = (result as any).insertId;
      const [rows] = await pool.query(`SELECT * FROM ${tableName} WHERE id = ?`, [insertId]);
      if (Array.isArray(rows) && rows.length > 0) {
        const row = rows[0] as any;
        if (row && typeof row === 'object' && 'id' in row) {
          row.id = String(row.id);
        }
        return [row] as any;
      }
    }

    return [result] as any;
  } catch (err: any) {
    console.error('DATABASE ERROR:', { sql: text, error: err.message });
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
