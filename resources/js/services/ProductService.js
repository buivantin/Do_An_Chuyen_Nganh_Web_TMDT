import axios from 'axios';

const ProductService = {
  async getCategories() {
    const { data } = await axios.get('/api/categories', {
      headers: { Accept: 'application/json' },
    });
    const list = Array.isArray(data) ? data : data.data || [];
    return list.filter((cat) => !cat.status || cat.status === 'active');
  },

  async search(keyword = '', categoryId = '', minPrice = '', maxPrice = '', sort = 'bestseller', page = 1) {
    const params = {
      page: Number(page) || 1,
      per_page: 12,
    };

    if (keyword && keyword.trim()) params.keyword = keyword.trim();
    if (categoryId) params.category_id = categoryId;
    if (minPrice !== '' && minPrice !== null) params.min_price = Number(minPrice);
    if (maxPrice !== '' && maxPrice !== null) params.max_price = Number(maxPrice);
    if (sort) params.sort = sort;

    const { data } = await axios.get('/api/products', {
      params,
      headers: { Accept: 'application/json' },
    });

    const rawList = Array.isArray(data.data) ? data.data : [];

    const items = rawList.map((item) => ({
      id: item.id,
      title: item.title || item.name || '',
      author: item.author || 'Đang cập nhật',
      category:
        typeof item.category === 'object' && item.category !== null
          ? item.category.name
          : item.category || item.category_name || '',
      category_id: item.category_id ?? item.category?.id ?? null,
      price: Number(item.price || 0),
      image: item.image || item.thumbnail || '',
    }));

    return {
      items,
      currentPage: data.current_page || data.meta?.current_page || params.page,
      lastPage: data.last_page || data.meta?.last_page || 1,
      total: data.total || data.meta?.total || items.length,
    };
  },

  async getById(id) {
    const { data } = await axios.get(`/api/products/${id}`, {
      headers: { Accept: 'application/json' },
    });

    const item = data.data || data;
    return {
      id: item.id,
      title: item.title || item.name || '',
      author: item.author || 'Đang cập nhật',
      description: item.description || '',
      stock: Number(item.stock ?? 0),
      price: Number(item.price || 0),
      image: item.image || item.thumbnail || '',
      category_id: item.category_id ?? item.category?.id ?? null,
      category:
        typeof item.category === 'object' && item.category !== null
          ? item.category.name
          : item.category || item.category_name || 'Sách',
    };
  },

  getAuthHeaders() {
    const token = localStorage.getItem("token");
    return {
      Authorization: `Bearer ${token}`,
      Accept: "application/json",
    };
  },

  async getCart() {
    const { data } = await axios.get("/api/cart", {
      headers: this.getAuthHeaders(),
    });

    const raw = data?.data?.items ?? data?.data ?? data?.items ?? data?.cart ?? data;
    const list = Array.isArray(raw) ? raw : [];

    return list.map((row) => {
      const product = row.product || row;
      const basePrice = Number(
        product.original_price ??
          row.original_price ??
          product.price ??
          row.price ??
          0
      );
      const discountPercent = Math.min(
        100,
        Math.max(
          0,
          Number(
            row.discount ??
              row.discount_percent ??
              product.discount ??
              product.discount_percent ??
              0
          )
        )
      );

      const explicitSalePrice = Number(
        row.final_price ??
          row.sale_price ??
          row.discounted_price ??
          product.final_price ??
          product.sale_price ??
          0
      );

      let finalPrice =
        explicitSalePrice > 0
          ? explicitSalePrice
          : Number(row.price ?? product.price ?? basePrice);

      if (discountPercent > 0 && basePrice > 0 && finalPrice >= basePrice) {
        finalPrice = Math.round(basePrice * (1 - discountPercent / 100));
      }

      const originalPrice =
        basePrice > finalPrice
          ? basePrice
          : Number(row.original_price ?? product.original_price ?? 0);

      return {
        ...row,
        product: row.product || null,
        id: row.id,
        product_id: row.product_id ?? product.id,
        quantity: Number(row.quantity || 1),
        name: product.name || product.title || row.name || row.title || "",
        author: product.author || row.author || "Đang cập nhật",
        publisher: product.publisher || row.publisher || "",
        published_year:
          product.published_year ||
          product.publish_year ||
          row.published_year ||
          "",
        cover_type: product.cover_type || row.cover_type || "",
        page_count:
          product.page_count ||
          product.pages ||
          row.page_count ||
          row.pages ||
          "",
        rating: Number(
          product.rating ?? product.average_rating ?? row.rating ?? 0
        ),
        category: product.category ?? row.category ?? null,
        category_id:
          product.category_id ?? product.category?.id ?? row.category_id ?? "",
        category_name:
          product.category_name ??
          product.category?.name ??
          row.category_name ??
          "",
        price: finalPrice,
        original_price: originalPrice,
        discount: discountPercent,
        stock: Number(product.stock ?? row.stock ?? 0),
        image:
          product.image ||
          product.image_path ||
          product.thumbnail ||
          row.image ||
          "",
      };
    });
  },

  async addToCart(productId, quantity = 1) {
    const { data } = await axios.post(
      "/api/cart/add",
      { product_id: productId, quantity },
      { headers: this.getAuthHeaders() }
    );
    return data;
  },

  async updateCartItem(cartItemId, quantity) {
    const { data } = await axios.put(
      `/api/cart/${cartItemId}`,
      { quantity },
      { headers: this.getAuthHeaders() }
    );
    return data;
  },

  async removeCartItem(cartItemId) {
    const { data } = await axios.delete(`/api/cart/${cartItemId}`, {
      headers: this.getAuthHeaders(),
    });
    return data;
  },
};

export default ProductService;