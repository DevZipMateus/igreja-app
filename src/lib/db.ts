import mysql from 'mysql2/promise';

/* 
  DATABASE LAYER - PRODUCTION VERSION (MYSQL OPTIMIZED)
*/

let pool: mysql.Pool | null = null;

if (process.env.DATABASE_URL) {
  try {
    // Garante que a URL use o protocolo mysql://
    const url = process.env.DATABASE_URL.replace('postgres://', 'mysql://').replace('postgresql://', 'mysql://');
    pool = mysql.createPool({
      uri: url,
      waitForConnections: true,
      connectionLimit: 10,
      queueLimit: 0
    });
    console.log('MySQL Pool Created');
  } catch (err) {
    console.error('MySQL Pool Error:', err);
  }
}

export async function query<T = any>(text: string, params?: any[]): Promise<T[]> {
  if (!pool) {
    console.warn('DB Pool not initialized, returning empty.');
    return [];
  }

  try {
    // 1. Tradução básica de PostgreSQL para MySQL
    // Substitui $1, $2 por ?
    let sql = text.replace(/\$\d+/g, '?');
    
    // Remove RETURNING * (MySQL não suporta)
    sql = sql.split(/RETURNING/i)[0].trim();

    // 2. Executa no MySQL
    const [result] = await pool.execute(sql, params);

    // 3. Trata o retorno
    if (sql.toLowerCase().startsWith('select')) {
      return result as T[];
    }

    // Se for INSERT/UPDATE, retorna um objeto simulado com o ID inserido
    if ('insertId' in result) {
      return [{ id: result.insertId, ...params }] as any;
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
  // Se for um SELECT normal, retorna a primeira linha
  return rows[0] as T;
}

export function getFullState() { return {}; }
export function setFullState(s: any) { }

export default { query, queryOne, getFullState, setFullState };
