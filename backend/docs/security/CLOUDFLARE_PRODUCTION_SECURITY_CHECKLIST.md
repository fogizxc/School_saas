# Cloudflare Edge & Production Origin Security Checklist

**Application**: Inspired Academy — Lumora Multi-School SaaS Architecture  
**Edge Infrastructure**: Cloudflare Reverse Proxy, WAF & CDN  
**Origin Server**: Nginx / PHP-FPM on Linux (Ubuntu 22.04 / 24.04 LTS)  
**Date**: November 2026  

---

## 1. Code-Verified vs Infrastructure-Dependent Controls

| Security Control | Verification Domain | Status in Repository | Required Production Action |
| :--- | :--- | :--- | :--- |
| **Trusted Proxy Configuration** | Application Tier | **VERIFIED** (`TrustProxies.php` configured) | Pinned to Cloudflare proxy headers |
| **Defensive HTTP Headers** | Application Tier | **VERIFIED** (`SecurityHeaders.php` active) | Emitted on all responses (CSP, HSTS, X-Frame) |
| **Application Rate Limiting** | Application Tier | **VERIFIED** (`throttle:60,1`, `throttle:5,1`) | Local defense-in-depth behind edge |
| **Full (Strict) TLS Mode** | Edge Tier | **INFRASTRUCTURE REQUIRED** | Configure in Cloudflare SSL/TLS dashboard |
| **Authenticated Origin Pulls (AOP)** | Origin & Edge Tier | **INFRASTRUCTURE REQUIRED** | Install Cloudflare Origin CA in Nginx |
| **Cloudflare Tunnel (`cloudflared`)** | Origin & Edge Tier | **RECOMMENDED ALTERNATIVE** | Deploy outbound-only daemon; close port 80/443 |
| **Origin Firewall Whitelist** | Network Tier | **INFRASTRUCTURE REQUIRED** | Restrict UFW / Security Group to Cloudflare IPs |
| **WAF Managed Ruleset** | Edge Tier | **INFRASTRUCTURE REQUIRED** | Enable Cloudflare Managed & OWASP Core Rules |

---

## 2. Step-by-Step Production Setup Checklist

### Step 1: Configure Cloudflare SSL/TLS Encryption
1. In the Cloudflare Dashboard, navigate to **SSL/TLS -> Overview**.
2. Set encryption mode to **Full (strict)**.
   > *Note*: "Flexible" mode sends unencrypted HTTP from Cloudflare to your origin and is strictly forbidden for applications processing financial or student data.
3. Under **SSL/TLS -> Edge Certificates**, enable **Always Use HTTPS** and **Minimum TLS Version: TLS 1.2** (TLS 1.3 Recommended).

---

### Step 2: Implement Authenticated Origin Pulls (AOP)
1. In Cloudflare Dashboard, navigate to **SSL/TLS -> Origin Server**.
2. Under **Authenticated Origin Pulls**, toggle the setting to **On**.
3. Download the official Cloudflare Origin Pull CA certificate:
   ```bash
   sudo mkdir -p /etc/nginx/certs
   sudo curl -s https://developers.cloudflare.com/ssl/static/authenticated_origin_pull_ca.pem -o /etc/nginx/certs/cloudflare_aop_ca.pem
   ```
4. Configure your Nginx virtual host (`/etc/nginx/sites-available/lumora.conf`):
   ```nginx
   server {
       listen 443 ssl http2;
       server_name app.lumoracluster.com *.lumoracluster.com;

       ssl_certificate /etc/ssl/certs/lumora_origin.pem;
       ssl_certificate_key /etc/ssl/private/lumora_origin.key;

       # Authenticated Origin Pull configuration
       ssl_client_certificate /etc/nginx/certs/cloudflare_aop_ca.pem;
       ssl_verify_client on;

       # ... existing Laravel root and fastcgi_pass directives ...
   }
   ```
5. Test and reload Nginx:
   ```bash
   sudo nginx -t && sudo systemctl reload nginx
   ```

---

### Step 3: Origin Firewall IP Restrictions (UFW / AWS Security Group)
If not using Cloudflare Tunnel, the origin server's firewall must drop any direct connection from non-Cloudflare IP addresses:
```bash
#!/bin/bash
# Allow Cloudflare IPv4 ranges
for ip in $(curl -s https://www.cloudflare.com/ips-v4); do
    sudo ufw allow proto tcp from $ip to any port 443 comment "Cloudflare IPv4"
done

# Allow Cloudflare IPv6 ranges
for ip in $(curl -s https://www.cloudflare.com/ips-v6); do
    sudo ufw allow proto tcp from $ip to any port 443 comment "Cloudflare IPv6"
done

# Allow SSH from bastion IP only
sudo ufw allow proto tcp from 10.0.0.0/8 to any port 22 comment "Internal Bastion SSH"

# Enable firewall and set default deny
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw enable
```

---

### Step 4: Strongly Recommended Alternative — Cloudflare Tunnel (`cloudflared`)
Deploying a Cloudflare Tunnel completely eliminates the need for open inbound firewall ports or public IP exposure:
```bash
# 1. Install cloudflared daemon
curl -L --output cloudflared.deb https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-linux-amd64.deb
sudo dpkg -i cloudflared.deb

# 2. Authenticate and create tunnel
cloudflared tunnel login
cloudflared tunnel create lumora-saas-tunnel

# 3. Configure ~/.cloudflared/config.yml:
# tunnel: <TUNNEL_UUID>
# credentials-file: /etc/cloudflared/<TUNNEL_UUID>.json
# ingress:
#   - hostname: app.lumoracluster.com
#     service: http://localhost:80
#   - service: http_status:404

# 4. Run as system service
sudo cloudflared service install
sudo systemctl start cloudflared
```

---

### Step 5: Edge WAF & Rate-Limiting Rules
1. Navigate to **Security -> WAF -> Managed Rules**.
   * Enable **Cloudflare Managed Ruleset** (Sensitivity: High, Action: Block).
   * Enable **Cloudflare OWASP Core Ruleset** (Paranoia Level: 2, Action: Block).
2. Under **Security -> WAF -> Rate Limiting Rules**:
   * Create Rule: `Protect Auth Endpoints`
     * Field: `URI Path` equals `/login`
     * Rate: 5 requests per 1 minute per IP address
     * Action: Managed Challenge (or Block for 1 hour).
