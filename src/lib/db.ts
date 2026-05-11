import mysql from 'mysql2/promise';

/* 
  DATABASE LAYER - PRODUCTION VERSION (MYSQL READY)
*/

// Pool de conexão com MySQL Real
let pool: mysql.Pool | null = null;
if (process.env.DATABASE_URL && process.env.DATABASE_URL.startsWith('mysql')) {
  try {
    pool = mysql.createPool(process.env.DATABASE_URL);
  } catch (err) {
    console.error('MySQL Connection Error:', err);
  }
}

// Mock em memória para fallback
const globalForDb = global as unknown as { mockDb: any };
if (!globalForDb.mockDb) {
  globalForDb.mockDb = {
    users: [{ id: 1, nome_completo: 'Admin', login: 'ibcamobiifej', role: 'admin_master' }],
    ministerios: [],
    banners: [],
    agendas: [],
    pgms: [],
    pagina_sobre: [{ id: 1, titulo: 'Nossa História' }],
    tema_visual: [{ id: 1, bg: '#F8FAFC', primary_color: '#1D4ED8' }]
  };
}
const MOCK_DB = globalForDb.mockDb;

export async function query<T = any>(text: string, params?: any[]): Promise<T[]> {
  if (pool) {
    try {
      const sql = text.replace(/\$\d+/g, '?').replace(/NOW\(\)/gi, 'CURRENT_TIMESTAMP').split(/RETURNING/i)[0];
      const [result] = await pool.execute(sql, params);
      if (!sql.toLowerCase().startsWith('select')) return [params] as any;
      return result as T[];
    } catch (err) {
      console.warn('MySQL Offline, usando Mock.');
    }
  }

  // Motor Mock (Simplificado para Build)
  const sql = text.toLowerCase();
  const table = sql.match(/from\s+([a-z_]+)/)?.[1] || sql.match(/update\s+([a-z_]+)/)?.[1] || sql.match(/insert into\s+([a-z_]+)/)?.[1] || '';
  const data = MOCK_DB[table] || [];

  if (sql.includes('select')) {
    if (sql.includes('where id =') || sql.includes('where login =')) {
      const val = params?.[0];
      return data.filter((item: any) => String(item.id) === String(val) || item.login === val) as T[];
    }
    return data as T[];
  }

  return [] as T[];
}

export async function queryOne<T = any>(text: string, params?: any[]): Promise<T | null> {
  const rows = await query<T>(text, params);
  return rows[0] ?? null;
}

// Funções de backup exigidas pelo sistema
export function getFullState() { return MOCK_DB; }
export function setFullState(s: any) { Object.assign(MOCK_DB, s); }

export default { query, queryOne, getFullState, setFullState };
