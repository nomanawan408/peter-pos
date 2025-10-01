import axios from 'axios';

export interface DashboardStats {
  totalRevenue: number;
  totalSales: number;
  totalProducts: number;
  totalCustomers: number;
  todayRevenue: number;
  todaySales: number;
  lowStockProducts: number;
  recentSales: any[];
  topProducts: any[];
}

export interface SalesTrend {
  date: string;
  total: number;
  count: number;
}

class DashboardService {
  private baseUrl = '/api/dashboard';

  async getDashboardStats(): Promise<DashboardStats> {
    try {
      const response = await axios.get('/api/reports/summary');
      return response.data;
    } catch (error) {
      console.error('Failed to fetch dashboard stats:', error);
      throw error;
    }
  }

  async getSalesTrend(days: number = 30): Promise<SalesTrend[]> {
    try {
      const response = await axios.get('/api/reports/sales-trend', {
        params: { days }
      });
      return response.data;
    } catch (error) {
      console.error('Failed to fetch sales trend:', error);
      throw error;
    }
  }

  async getRecentSales(limit: number = 10): Promise<any[]> {
    try {
      const response = await axios.get('/api/sales/recent-sales', {
        params: { limit }
      });
      return response.data;
    } catch (error) {
      console.error('Failed to fetch recent sales:', error);
      throw error;
    }
  }

  async getTopProducts(limit: number = 5): Promise<any[]> {
    try {
      const response = await axios.get('/api/reports/top-products', {
        params: { limit }
      });
      return response.data;
    } catch (error) {
      console.error('Failed to fetch top products:', error);
      throw error;
    }
  }

  async getLowStockProducts(limit: number = 10): Promise<any[]> {
    try {
      const response = await axios.get('/api/inventory/low-stock', {
        params: { limit }
      });
      return response.data;
    } catch (error) {
      console.error('Failed to fetch low stock products:', error);
      throw error;
    }
  }

  async getDailySales(): Promise<any[]> {
    try {
      const response = await axios.get('/api/sales/daily-sales');
      return response.data;
    } catch (error) {
      console.error('Failed to fetch daily sales:', error);
      throw error;
    }
  }
}

export default new DashboardService();
