(function () {
  const BASE = (window.__APP_BASE__ || '').replace(/\/$/, '');
  const API_BASE = `${BASE}/api`;

  async function request(method, resource, { id = null, query = {}, body = null } = {}) {
    const url = new URL(API_BASE, window.location.origin);
    if (resource) url.searchParams.set("resource", resource);
    if (id) url.searchParams.set("id", id);
    if (query && typeof query === "object") {
      Object.keys(query).forEach(k => url.searchParams.set(k, query[k]));
    }

    const opts = { method, headers: {} };

    if (body instanceof FormData) {
      opts.body = body;
    } else if (body && typeof body === "object") {
      opts.headers["Content-Type"] = "application/json";
      opts.body = JSON.stringify(body);
    }

    if ((method === "PUT" || method === "PATCH" || method === "DELETE") && body instanceof FormData) {
      opts.method = "POST";
      body.set("_method", method);
    }

    const res = await fetch(url.toString(), opts);
    const text = await res.text();
    let json;
    try { 
      json = JSON.parse(text); 
    } catch { 
      throw new Error(text || `HTTP ${res.status}`); 
    }
    

    if (!res.ok) {
      throw new Error(json.message || `HTTP ${res.status}`);
    }
    
    if (json.status === "error") {
      throw new Error(json.message || "Unknown error occurred");
    }
    
    return json;
  }

  window.ApiService = {
    list: (resource, query = {}) => request("GET", resource, { query }),
    get: (resource, id) => request("GET", resource, { id }),
    getAll: (resource, query = {}) => request("GET", resource, { query }),
    create: (resource, formDataOrObject) => request("POST", resource, { body: formDataOrObject }),
    update: (resource, id, formDataOrObject) => request("PUT", resource, { id, body: formDataOrObject }),
    remove: (resource, id) => request("DELETE", resource, { id, body: new FormData() }),
  };
})();
