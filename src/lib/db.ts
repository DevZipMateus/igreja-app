import mysql from 'mysql2/promise';

/* 
  DATABASE LAYER - PRODUCTION VERSION (RELIABLE OBJECT RECOVERY)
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
    // 1. Tradução básica
    let sql = text.replace(/\$\d+/g, '?');
    
    // 2. Detecta se é um INSERT e extrai o nome da tabela para o RECOVERY
    const isInsert = sql.toLowerCase().trim().startsWith('insert');
    let tableName = '';
    if (isInsert) {
      const match = sql.match(/into\s+([^\s\(]+)/i);
      if (match) tableName = match[1];
    }

    // 3. Remove RETURNING
    sql = sql.split(/returning/i)[0].trim();

    // 4. Executa a Query
    const [result] = await pool.query(sql, params || []);

    // 5. Se for SELECT, trata IDs e retorna
    if (Array.isArray(result)) {
      return result.map((row: any) => {
        if (row.id !== undefined) row.id = String(row.id);
        return row;
      }) as T[];
    }

    // 6. SE FOR INSERT: RECUPERA O OBJETO COMPLETO (FUNDAMENTAL!)
    if (isInsert && result && 'insertId' in (result as any)) {
      const insertId = (result as any).insertId;
      // Busca o registro que acabou de ser criado para devolver ao Front-end
      const [rows] = await pool.query(`SELECT * FROM ${tableName} WHERE id = ?`, [insertId]);
      if (Array.isArray(rows) && rows.length > 0) {
        const row = rows[0];
        if (row.id !== undefined) row.id = String(row.id);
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
