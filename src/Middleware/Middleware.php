<?php


namespace Antmin\Middleware;

use Antmin\Common\Limit;
use Closure;
use Antmin\Exceptions\CommonException;
use Antmin\Http\Services\AccountService;

class Middleware
{
    private const IP_REQUEST_LIMIT  = 200;
    private const IP_REQUEST_WINDOW = 60;

    /**
     * 构造函数注入依赖
     */
    public function __construct(
        protected AccountService $accountService,
    )
    {
        # 依赖已通过容器自动注入
    }

    /**
     * 中间件操作
     * @param $request
     * @param Closure $next
     * @return mixed
     * @throws CommonException
     */
    public function handle($request, Closure $next)
    {
        $path            = $request->path();
        $method          = self::getMethodName($path);
        $token           = $request->header('Access-Token');
        $pageNo           = max(1, (int) $request->input('pageNo', $request->input('page', 1)));
        $request['pageNo'] = $pageNo;
        $request['page']   = $pageNo;

        $ip       = $request->ip() ?: 'unknown';
        $limitKey = 'middleware_ip_' . md5($ip);
        if (!Limit::handle($limitKey, self::IP_REQUEST_LIMIT, self::IP_REQUEST_WINDOW)) {
            throw new CommonException('您的请求太快了，超过了最大允许量！');
        }

        # 过滤
        if (in_array($method, Filter::getFilterMethod())) {
            return $next($request);
        }

        if (empty($token)) {
            throw new CommonException('Access-Token 不存在', [], -1, 401);
        }
        $accountId            = $this->accountService->getAccountIdByToken($token);
        $request['accountId'] = $accountId;
        return $next($request);
    }

    /**
     * 方法名称
     * @param string $path
     * @return string
     */
    private function getMethodName(string $path): string
    {
        $result = '';
        # 如果字符串以 'api' 开头，按 '/' 分割并获取第二部分
        $parts = explode('/', $path);
        if (str_starts_with($path, 'api')) {
            $result = $parts[2] ?? '';
        }
        if (empty($result)) {
            throw new CommonException('请求路径非法');
        }
        return $result;
    }

}
